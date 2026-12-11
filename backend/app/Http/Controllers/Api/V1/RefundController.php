<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Pembayaran;
use App\Models\Refund;
use App\Models\RefundEvent;
use App\Services\Financial\CashLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RefundController extends Controller
{
    /**
     * Karyawan request refund — generate refund request (status: diajukan).
     */
    public function request(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_pesanan' => ['required', 'integer', 'exists:pesanan,id_pesanan'],
            'id_pembayaran' => ['nullable', 'integer', 'exists:pembayaran,id_pembayaran'],
            'nominal' => ['required', 'numeric', 'min:0.01'],
            'metode' => ['required', 'string', 'max:50'],
            'alasan' => ['required', 'string', 'max:1000'],
            'jenis_refund' => ['nullable', 'string', 'in:pembayaran,expired_funds'],
        ]);

        $refund = DB::transaction(function () use ($validated) {
            $order = Pesanan::findOrFail($validated['id_pesanan']);

            if ($order->status_pesanan === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'id_pesanan' => 'Pesanan dibatalkan tidak dapat direfund.',
                ]);
            }

            $pembayaran = null;
            if (! empty($validated['id_pembayaran'])) {
                $pembayaran = Pembayaran::where('id_pembayaran', $validated['id_pembayaran'])
                    ->where('id_pesanan', $order->id_pesanan)
                    ->firstOrFail();

                if ($pembayaran->status_pembayaran !== 'berhasil') {
                    throw ValidationException::withMessages([
                        'id_pembayaran' => 'Hanya pembayaran berhasil yang dapat direfund.',
                    ]);
                }
            }

            $kodeRefund = 'RFD-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8));

            $refund = Refund::create([
                'kode_refund' => $kodeRefund,
                'id_pesanan' => $order->id_pesanan,
                'id_pembayaran' => $pembayaran?->id_pembayaran,
                'jenis_refund' => $validated['jenis_refund'] ?? 'pembayaran',
                'nominal' => $validated['nominal'],
                'metode' => $validated['metode'],
                'status' => 'diajukan',
                'alasan' => $validated['alasan'],
                'requested_by' => Auth::id(),
            ]);

            RefundEvent::create([
                'id_refund' => $refund->id_refund,
                'action' => 'requested',
                'status_sebelumnya' => null,
                'status_selanjutnya' => 'diajukan',
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
                'reason' => $validated['alasan'],
                'occurred_at' => now(),
            ]);

            return $refund;
        });

        return response()->json([
            'success' => true,
            'message' => 'Permintaan refund berhasil diajukan.',
            'data' => $refund->load(['pesanan', 'pembayaran']),
        ], 201);
    }

    /**
     * Owner view: list all refund requests.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Refund::with(['pesanan', 'pembayaran'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('created_at');

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage)->withQueryString());
    }

    /**
     * Owner view: single refund detail.
     */
    public function show(Refund $refund): JsonResponse
    {
        $refund->load(['pesanan', 'pembayaran', 'refundEvents']);

        return response()->json([
            'success' => true,
            'data' => $refund,
        ]);
    }

    /**
     * Owner approve refund — sets status to 'disetujui' (becomes liability).
     */
    public function approve(Request $request, Refund $refund): JsonResponse
    {
        if ($refund->status !== 'diajukan') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya refund berstatus diajukan yang dapat disetujui.',
            ], 422);
        }

        DB::transaction(function () use ($refund) {
            $refund->update([
                'status' => 'disetujui',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            RefundEvent::create([
                'id_refund' => $refund->id_refund,
                'action' => 'approved',
                'status_sebelumnya' => 'diajukan',
                'status_selanjutnya' => 'disetujui',
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
                'reason' => 'Disetujui oleh Owner.',
                'occurred_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Refund disetujui.',
            'data' => $refund->fresh(['pesanan', 'pembayaran']),
        ]);
    }

    /**
     * Owner reject refund.
     */
    public function reject(Request $request, Refund $refund): JsonResponse
    {
        if ($refund->status !== 'diajukan') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya refund berstatus diajukan yang dapat ditolak.',
            ], 422);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($refund, $validated) {
            $refund->update([
                'status' => 'ditolak',
                'rejected_by' => Auth::id(),
                'rejected_at' => now(),
            ]);

            RefundEvent::create([
                'id_refund' => $refund->id_refund,
                'action' => 'rejected',
                'status_sebelumnya' => 'diajukan',
                'status_selanjutnya' => 'ditolak',
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
                'reason' => $validated['reason'] ?? 'Ditolak oleh Owner.',
                'occurred_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Refund ditolak.',
            'data' => $refund->fresh(['pesanan', 'pembayaran']),
        ]);
    }

    /**
     * Owner pay refund — sets status to 'dibayarkan' (reduces cash + net revenue).
     */
    public function pay(Request $request, Refund $refund): JsonResponse
    {
        // Idempotent: re-paying an already-paid refund is a successful no-op
        // (keeps the original paid_at / ledger entry intact).
        if ($refund->status === 'dibayarkan') {
            return response()->json([
                'success' => true,
                'message' => 'Refund sudah dibayarkan.',
                'data' => $refund->fresh(['pesanan', 'pembayaran']),
            ]);
        }

        if ($refund->status !== 'disetujui') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya refund berstatus disetujui yang dapat dibayarkan.',
            ], 422);
        }

        $validated = $request->validate([
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($refund, $validated) {
            // Cap: nominal refund tidak boleh melebihi nominal yang dapat dikembalikan
            // (sisa otorisasi pada pembayaran terkait). Ini mencegah refund
            // melebihi hak pengembalian pelanggan.
            if (!empty($refund->id_pembayaran)) {
                $pembayaran = Pembayaran::where('id_pembayaran', $refund->id_pembayaran)->first();
                if ($pembayaran) {
                    $alreadyRefunded = (float) Refund::where('id_pembayaran', $refund->id_pembayaran)
                        ->where('status', 'dibayarkan')
                        ->sum('nominal');
                    $refundable = (float) $pembayaran->amount_applied;
                    $available = max(0, $refundable - $alreadyRefunded);

                    if ((float) $refund->nominal > $available + 0.01) {
                        throw ValidationException::withMessages([
                            'nominal' => 'Nominal refund melebihi sisa yang dapat dikembalikan.',
                        ]);
                    }
                }
            }

            $refund->update([
                'status' => 'dibayarkan',
                'paid_by' => Auth::id(),
                'paid_at' => now(),
                'reference_number' => $validated['reference_number'] ?? $refund->reference_number,
            ]);

            // Post cash ledger outflow (idempotent via refund-paid-<id> key).
            CashLedgerService::recordRefundPaid($refund);

            RefundEvent::create([
                'id_refund' => $refund->id_refund,
                'action' => 'paid',
                'status_sebelumnya' => 'disetujui',
                'status_selanjutnya' => 'dibayarkan',
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
                'reason' => 'Refund dibayarkan oleh Owner.',
                'occurred_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Refund dibayarkan.',
            'data' => $refund->fresh(['pesanan', 'pembayaran']),
        ]);
    }
}
