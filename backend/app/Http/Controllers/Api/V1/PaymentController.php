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
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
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
     * Otorisasi via route middleware permission:payments.create.
     * Owner & Karyawan: dapat mencatat pembayaran.
     * Admin: tidak memiliki permission ini.
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validated();

        $idempotencyKey = $validated['idempotency_key'] ?? null;

        if (!$idempotencyKey) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Idempotency key wajib diisi.',
            ]);
        }

        $payloadHash = hash(
            'sha256',
            json_encode($validated, JSON_THROW_ON_ERROR)
        );

        try {
            return DB::transaction(
                function () use ($validated, $idempotencyKey, $payloadHash, $user): JsonResponse {
                    // Kunci pesanan untuk mencegah pembayaran bersamaan
                    // pada pesanan yang sama.
                    $order = Pesanan::whereKey($validated['id_pesanan'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    // Idempotency key bersifat global.
                    $existing = Pembayaran::where(
                        'idempotency_key',
                        $idempotencyKey
                    )->first();

                    if ($existing) {
                        $sameOrder = (string) $existing->id_pesanan
                            === (string) $validated['id_pesanan'];

                        $samePayload = hash_equals(
                            (string) $existing->payload_hash,
                            $payloadHash
                        );

                        if (!$sameOrder || !$samePayload) {
                            throw new ConflictHttpException(
                                'Idempotency key sudah digunakan untuk transaksi berbeda.'
                            );
                        }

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
        } catch (QueryException $exception) {
            // Hanya tangani duplicate-key pada unique index idempotency.
            $isIdempotencyDuplicate =
                (int) ($exception->errorInfo[1] ?? 0) === 1062
                && str_contains(
                    $exception->getMessage(),
                    'pembayaran_idempotency_key_unique'
                );

            if (!$isIdempotencyDuplicate) {
                throw $exception;
            }

            // Ambil pembayaran yang berhasil dibuat oleh request lain.
            $existing = Pembayaran::where(
                'idempotency_key',
                $idempotencyKey
            )->first();

            if (!$existing) {
                throw $exception;
            }

            $sameOrder = (string) $existing->id_pesanan
                === (string) $validated['id_pesanan'];

            $samePayload = hash_equals(
                (string) $existing->payload_hash,
                $payloadHash
            );

            if (!$sameOrder || !$samePayload) {
                throw new ConflictHttpException(
                    'Idempotency key sudah digunakan untuk transaksi berbeda.'
                );
            }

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
    }
}
