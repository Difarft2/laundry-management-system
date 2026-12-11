<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Payment\StorePaymentRequest;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\MetodePembayaran;
use App\Services\Payments\PaymentQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
// use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PaymentController extends Controller
{
    /**
     * Query dasar pembayaran beserta relasinya.
     *
     * @return Builder<Pembayaran>
     */
    private function paymentQuery(): Builder
    {
        return Pembayaran::with([
            'pesanan',
            'metodePembayaran',
            'user',
        ]);
    }

    /**
     * Riwayat seluruh pembayaran (dipakai admin & owner secara read-only).
     */
    public function index(Request $request)
    {
        $query = PaymentQuery::applyFilters(
            $this->paymentQuery(),
            $request
        );

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        return PaymentResource::collection(
            $query
                ->latest('tanggal_pembayaran')
                ->latest('id_pembayaran')
                ->paginate($perPage)
                ->withQueryString()
        );
    }

    /**
     * Detail pembayaran.
     */
    public function show(Pembayaran $payment): PaymentResource
    {
        $payment->load([
            'pesanan',
            'metodePembayaran',
            'user',
        ]);

        return new PaymentResource($payment);
    }

    /**
     * Catat pembayaran lanjutan untuk pesanan (DP/angsuran/pelunasan).
     *
     * Owner DITOLAK untuk mencatat pembayaran (hanya Karyawan yang berwenang).
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $user = $request->user();

        // Owner DITOLAK mencatat pembayaran.
        if ($user !== null && $user->hasRole('owner')) {
            return response()->json([
                'success' => false,
                'message' => 'Owner tidak memiliki permission untuk mencatat pembayaran.',
            ], 403);
        }

        $validated = $request->validated();

        $idempotencyKey = $validated['idempotency_key'] ?? null;

        if (! $idempotencyKey) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Idempotency key wajib diisi.',
            ]);
        }

        $payloadHash = hash(
            'sha256',
            json_encode($validated, JSON_THROW_ON_ERROR)
        );

        return DB::transaction(
            function () use (
                $validated,
                $idempotencyKey,
                $payloadHash,
                $user
            ): JsonResponse {
                // Kunci pesanan untuk mencegah pembayaran bersamaan.
                $order = Pesanan::whereKey($validated['id_pesanan'])
                    ->lockForUpdate()
                    ->firstOrFail();

                // Pemeriksaan idempotency dilakukan setelah memperoleh lock.
                $existing = Pembayaran::where('idempotency_key', $idempotencyKey)
                    ->where('id_pesanan', $validated['id_pesanan'])
                    ->first();

                if ($existing) {
                    if (hash_equals(
                        (string) $existing->payload_hash,
                        $payloadHash
                    )) {
                        $existing->load([
                            'pesanan',
                            'metodePembayaran',
                            'user',
                        ]);

                        return response()->json([
                            'success' => true,
                            'message' => 'Pembayaran sudah dicatat.',
                            'data' => new PaymentResource($existing),
                        ], 200);
                    }

                    throw new ConflictHttpException(
                        'Idempotency key sudah digunakan dengan payload berbeda.'
                    );
                }

                if ($order->status_pesanan === 'dibatalkan') {
                    throw ValidationException::withMessages([
                        'id_pesanan' => 'Pesanan yang dibatalkan tidak dapat menerima pembayaran.',
                    ]);
                }

                // Hitung sisa tagihan hanya dari pembayaran berhasil.
                $terbayar = (float) $order->pembayaran()
                    ->where('status_pembayaran', 'berhasil')
                    ->sum('amount_applied');

                $outstanding = round(
                    (float) $order->total_harga - $terbayar,
                    2
                );

                if ($outstanding <= 0) {
                    throw ValidationException::withMessages([
                        'id_pesanan' => 'Tagihan pesanan ini sudah lunas.',
                    ]);
                }

                $amountReceived = (float) $validated['amount_received'];

                $metode = MetodePembayaran::findOrFail(
                    $validated['id_metode_pembayaran']
                );

                $isCash = $metode->kode === 'tunai';

                // Pastikan kedua variabel selalu terdefinisi.
                $amountApplied = 0.0;
                $changeAmount = 0.0;

                if ($isCash) {
                    // Tunai: kelebihan pembayaran menjadi kembalian.
                    $amountApplied = min(
                        $amountReceived,
                        $outstanding
                    );

                    $changeAmount = max(
                        0,
                        $amountReceived - $amountApplied
                    );
                } else {
                    // Transfer/QRIS tidak menerima kelebihan pembayaran.
                    if ($amountReceived > $outstanding) {
                        throw ValidationException::withMessages([
                            'amount_received' => 'Jumlah uang diterima melebihi sisa tagihan.',
                        ]);
                    }

                    $amountApplied = $amountReceived;
                }

                if ($amountApplied <= 0) {
                    throw ValidationException::withMessages([
                        'amount_received' => 'Nominal bayar tidak valid.',
                    ]);
                }

                $payment = $order->pembayaran()->create([
                    'id_metode_pembayaran' => $validated['id_metode_pembayaran'],
                    'id_user' => $user?->getAuthIdentifier(),
                    'kode_pembayaran' => 'PAY-'
                        . now()->format('Ymd')
                        . '-'
                        . Str::upper(Str::random(10)),
                    'jumlah_bayar' => $amountApplied,
                    'idempotency_key' => $idempotencyKey,
                    'amount_received' => $amountReceived,
                    'amount_applied' => $amountApplied,
                    'change_amount' => $changeAmount,
                    'jenis_pembayaran' => $validated['jenis_pembayaran'],
                    'status_pembayaran' => 'berhasil',
                    'tanggal_pembayaran' => now(),
                    'catatan' => $validated['catatan'] ?? null,
                    'payload_hash' => $payloadHash,
                ]);

                $payment->load([
                    'pesanan',
                    'metodePembayaran',
                    'user',
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Pembayaran berhasil dicatat.',
                    'data' => new PaymentResource($payment),
                ], 201);
            },
            3
        );
    }
}
