<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Exceptions\OrderTransitionException;
use App\Http\Requests\Api\V1\Order\StoreOrderRequest;
use App\Http\Requests\Api\V1\Order\UpdateOrderRequest;
use App\Http\Resources\Api\V1\DeliveryTaskResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\Pesanan;
use App\Services\Order\OrderStatusFlow;
use App\Services\Order\OrderStatusService;
use App\Services\OrderInvoiceImage;
use App\Services\OrderReceiptImage;
use App\Services\WahaService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** Status utama pesanan yang diizinkan. Tahapan proses tidak diterima di sini. */
    private const ORDER_STATUSES = [
        'menunggu',
        'diproses',
        'siap_diambil',
        'selesai',
        'dibatalkan',
    ];

    /**
     * Hitung estimasi selesai dari durasi terlama yang dipilih.
     *
     * Durasi layanan tersimpan dalam jam (estimasi_max_jam, fallback ke
     * estimasi_min_jam). Estimasi dihitung dari tanggal masuk, sehingga
     * nilai yang disimpan di database selalu konsisten dengan preview
     * yang ditampilkan di form.
     *
    * @param  \Illuminate\Support\Collection<int|string, Layanan>  $layanans
     * @param  array<int, array<string, mixed>>|\Illuminate\Support\Collection<int, \App\Models\DetailPesanan>  $details
        * @param  Carbon  $tanggalMasuk
     */
    private function hitungEstimasiSelesai($layanans, $details, $tanggalMasuk): ?Carbon
    {
        $estimasiJam = collect($details)
            ->map(function ($detail) use ($layanans) {
                $idLayanan = is_array($detail)
                    ? ($detail['id_layanan'] ?? null)
                    : ($detail->id_layanan ?? null);

                $waktu = $layanans->get($idLayanan)?->waktuLayanan;

                if (!$waktu) {
                    return null;
                }

                $max = (int) ($waktu->estimasi_max_jam ?? 0);
                $min = (int) ($waktu->estimasi_min_jam ?? 0);

                return $max > 0 ? $max : ($min > 0 ? $min : null);
            })
            ->filter(fn ($jam) => $jam !== null && $jam > 0)
            ->max();

        if (!$estimasiJam) {
            return null;
        }

        return Carbon::parse($tanggalMasuk)->addHours((int) $estimasiJam);
    }

    private function orderQuery()
    {
        return Pesanan::with([
            'detailPesanan.layanan.waktuLayanan',
            'detailPesanan.prosesLaundry.riwayatProses.user',
            'pembayaran',
            'pembayaran.metodePembayaran',
            'pembayaran.user',
            'riwayatStatus.user',
            'antarJemput.kurir',
        ]);
    }

    public function index(Request $request)
    {
        $query = $this->orderQuery();

        $query->when($request->filled('search'), function ($query) use ($request) {
            $search = $request->search;

            $query->where(function ($query) use ($search) {
                $query->where('kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        });

        $query->when($request->filled('status_pesanan'), function ($query) use ($request) {
            $query->where('status_pesanan', $request->status_pesanan);
        });

        $query->when($request->filled('tanggal_mulai') || $request->filled('tanggal_selesai'), function ($query) use ($request) {
            // Rentang tanggal menyaring pesanan masuk. Pesanan aktif (masih
            // dikerjakan) tetap ikut lewat include_active agar pekerjaan aktif
            // tidak hilang hanya karena di luar rentang.
            $includeActive = $request->boolean('include_active');

            $query->where(function ($query) use ($request, $includeActive) {
                $query->where(function ($query) use ($request) {
                    if ($request->filled('tanggal_mulai')) {
                        $query->whereDate('tanggal_masuk', '>=', $request->tanggal_mulai);
                    }

                    if ($request->filled('tanggal_selesai')) {
                        $query->whereDate('tanggal_masuk', '<=', $request->tanggal_selesai);
                    }
                });

                if ($includeActive) {
                    $query->orWhereIn('status_pesanan', ['menunggu', 'diproses', 'finishing', 'siap_diambil']);
                }
            });
        });

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $orders = $query
            ->latest('tanggal_masuk')
            ->paginate($perPage)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Pesanan $order)
    {
        $order->load([
            'detailPesanan.layanan.waktuLayanan',
            'detailPesanan.prosesLaundry.riwayatProses.user',
            'pembayaran',
            'pembayaran.metodePembayaran',
            'pembayaran.user',
            'riwayatStatus.user',
            'antarJemput.kurir',
        ]);

        return new OrderResource($order);
    }

    /**
     * Cari pesanan berdasarkan kode yang tertanam pada QR.
     */
    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'kode_pesanan' => ['required', 'string', 'max:50'],
        ]);

        $kode = Str::upper(trim($validated['kode_pesanan']));

        $order = $this->orderQuery()
            ->where('kode_pesanan', $kode)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan dengan kode tersebut tidak ditemukan.',
            ], 404);
        }

        return new OrderResource($order);
    }

    /**
     * Cetak struk pesanan sebagai PNG, lengkap dengan QR untuk update status.
     */
    public function receipt(Pesanan $order, OrderReceiptImage $receipt)
    {
        return response($receipt->generate($order), 200)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'inline; filename="struk-' . $order->kode_pesanan . '.png"');
    }

    /**
     * Invoice pesanan sebagai PNG. QR berisi URL tracking publik, bukan tautan
     * teks seperti pada pesan WhatsApp.
     */
    public function invoice(Pesanan $order, OrderInvoiceImage $invoice)
    {
        return response($invoice->generate($order), 200)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'inline; filename="invoice-' . $order->kode_pesanan . '.png"');
    }

    /**
     * Kirim invoice melalui WAHA memakai service yang sama dengan notifikasi
     * otomatis. Kunci singkat mencegah pengiriman ganda akibat klik berulang.
     */
    public function sendInvoiceWhatsapp(Pesanan $order, WahaService $waha)
    {
        $lockKey = 'invoice-wa-send:' . $order->id_pesanan;

        // Cegah request ganda/double-click, tapi tetap izinkan kirim ulang
        // setelah jeda singkat.
        if (!Cache::add($lockKey, true, now()->addSeconds(5))) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice baru saja dikirim atau sedang diproses. Tunggu beberapa saat sebelum mengirim ulang.',
            ], 429);
        }

        $sent = false;

        try {
            $sent = $waha->sendOrderInvoice($order);
        } catch (\Throwable $exception) {
            Log::error('Gagal mengirim invoice melalui WAHA.', [
                'kode_pesanan' => $order->kode_pesanan,
                'error' => $exception->getMessage(),
            ]);
        }

        if (!$sent) {
            Cache::forget($lockKey);

            return response()->json([
                'success' => false,
                'message' => 'Invoice gagal dikirim melalui WhatsApp. Periksa koneksi atau konfigurasi WAHA.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice berhasil dikirim ke WhatsApp pelanggan.',
        ]);
    }

    /**
     * Buat tugas pengantaran dari pesanan yang sudah siap diambil.
     *
     * Tugas dibuat tanpa kurir agar tampil sebagai "menunggu kurir" dan
     * diambil sendiri oleh kurir lewat endpoint accept.
     */
    public function createDelivery(Request $request, Pesanan $order)
    {
        $validated = $request->validate([
            'alamat_tujuan' => ['nullable', 'string'],
            'nama_penerima' => ['nullable', 'string', 'max:150'],
            'no_hp_penerima' => ['nullable', 'string', 'max:20'],
            'jadwal' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use ($validated, $order) {
            $order = Pesanan::whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status_pesanan !== 'siap_diambil') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pesanan hanya dapat diantar saat statusnya siap diambil.',
                ], 422);
            }

            $tugasAktif = $order->antarJemput()
                ->where('jenis_antar_jemput', 'pengantaran')
                ->whereNotIn('status_antar_jemput', ['selesai', 'gagal'])
                ->exists();

            if ($tugasAktif) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pesanan ini sudah memiliki tugas pengantaran yang masih berjalan.',
                ], 422);
            }

            $alamatTujuan = trim((string) ($validated['alamat_tujuan'] ?? $order->alamat));

            if ($alamatTujuan === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Alamat pelanggan belum tersedia. Lengkapi alamat pesanan terlebih dahulu.',
                ], 422);
            }

            $task = $order->antarJemput()->create([
                'id_kurir' => null,
                'jenis_antar_jemput' => 'pengantaran',
                'status_antar_jemput' => 'menunggu',
                'alamat_tujuan' => $alamatTujuan,
                'nama_penerima' => $validated['nama_penerima'] ?? $order->nama_pelanggan,
                'no_hp_penerima' => $validated['no_hp_penerima'] ?? $order->no_hp,
                'jadwal' => $validated['jadwal'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $task->riwayatAntarJemput()->create([
                'id_user' => Auth::id(),
                'status_sebelumnya' => null,
                'status_selanjutnya' => 'menunggu',
                'keterangan' => 'Tugas pengantaran dibuat dari pesanan siap diambil.',
                'tanggal_perubahan' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tugas pengantaran dibuat. Menunggu kurir menerima tugas.',
                'data' => new DeliveryTaskResource($task->load([
                    'pesanan',
                    'kurir',
                    'riwayatAntarJemput' => fn ($query) => $query
                        ->with('user')
                        ->latest('tanggal_perubahan'),
                ])),
            ], 201);
        });
    }

    public function store(StoreOrderRequest $request)
    {
        $user = $request->user();

        if (! $user->hasPermissionTo('orders.create')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk membuat pesanan.',
            ], 403);
        }

        $validated = $request->validated();

        $details = $validated['detail_pesanan'];

        $layananIds = collect($details)
            ->pluck('id_layanan')
            ->unique()
            ->values();

        /** @var \Illuminate\Support\Collection<int|string, Layanan> $layanans */
        $layanans = Layanan::with('waktuLayanan')
            ->whereIn('id_layanan', $layananIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id_layanan');

        if ($layanans->count() !== $layananIds->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Terdapat layanan yang tidak aktif atau tidak ditemukan.',
            ], 422);
        }

        $estimasiSelesai = $this->hitungEstimasiSelesai(
            $layanans,
            $details,
            $validated['tanggal_masuk']
        );

        $subtotal = 0;

        foreach ($details as $detail) {
            $layanan = $layanans->get($detail['id_layanan']);

            $subtotal += (float) $layanan->harga * (float) $detail['jumlah'];
        }

        $subtotal = round($subtotal, 2);
        $diskon = round((float) ($validated['diskon'] ?? 0), 2);

        if ($diskon > $subtotal) {
            return response()->json([
                'success' => false,
                'message' => 'Diskon tidak boleh melebihi subtotal pesanan.',
            ], 422);
        }

        $caraBayar = $validated['cara_bayar'] ?? 'later';

        $order = DB::transaction(function () use (
            $validated,
            $details,
            $layanans,
            $estimasiSelesai,
            $subtotal,
            $diskon,
            $caraBayar
        ) {
            $order = Pesanan::create([
                'id_user' => Auth::id(),
                'kode_pesanan' => 'ORD-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8)),
                'nama_pelanggan' => $validated['nama_pelanggan'],
                'no_hp' => $validated['no_hp'],
                'alamat' => $validated['alamat'] ?? null,
                'tanggal_masuk' => $validated['tanggal_masuk'],
                'estimasi_selesai' => $estimasiSelesai,
                'status_pesanan' => 'menunggu',
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_harga' => $subtotal - $diskon,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            foreach ($details as $detail) {
                $layanan = $layanans->get($detail['id_layanan']);

                $detailPesanan = $order->detailPesanan()->create([
                    'id_layanan' => $layanan->id_layanan,
                    'nama_layanan' => $layanan->nama_layanan,
                    'harga_satuan' => $layanan->harga,
                    'jumlah' => $detail['jumlah'],
                    'satuan' => $layanan->jenis_layanan === 'kiloan' ? 'kg' : 'pcs',
                    'subtotal' => round(
                        (float) $layanan->harga * (float) $detail['jumlah'],
                        2
                    ),
                    'catatan' => $detail['catatan'] ?? null,
                ]);

                $detailPesanan->prosesLaundry()->create([
                    'status_proses' => 'menunggu',
                ]);
            }

            if ($caraBayar === 'now') {
                $metode = MetodePembayaran::find($validated['id_metode_pembayaran']);
                $statusPembayaran = ($validated['status_pembayaran'] ?? 'pending') === 'berhasil'
                    ? 'berhasil'
                    : 'menunggu';
                $jenisPembayaran = (float) $validated['jumlah_bayar'] >= (float) ($subtotal - $diskon)
                    ? 'pelunasan'
                    : 'dp';

                // P1: pembayaran yang berhasil WAJIB mengisi amount_applied,
                // amount_received, change_amount, status, sumber agar
                // RefundService::capFor (basis amount_applied) benar.
                // Selaras dengan V1 PaymentController & V2 PaymentAttemptService;
                // tidak mengubah aturan jumlah_bayar/jenis/status/total.
                $orderTotal = round((float) ($subtotal - $diskon), 2);
                $alreadyApplied = (float) $order->pembayaran()
                    ->where('status_pembayaran', 'berhasil')
                    ->sum('amount_applied');
                $outstanding = max(0.0, round($orderTotal - $alreadyApplied, 2));

                $jumlahBayar = (float) $validated['jumlah_bayar'];
                $isCash = ($metode?->kode ?? null) === 'tunai';

                // Hanya pembayaran berhasil yang mengalokasi dana; amount_applied
                // tidak pernah melebihi outstanding. Pembayaran menunggu -> 0.
                if ($statusPembayaran === 'berhasil') {
                    $amountApplied = min($jumlahBayar, $outstanding);
                    $amountReceived = $jumlahBayar;
                    $changeAmount = $isCash ? max(0.0, $jumlahBayar - $amountApplied) : 0.0;
                } else {
                    $amountApplied = 0.0;
                    $amountReceived = 0.0;
                    $changeAmount = 0.0;
                }

                $order->pembayaran()->create([
                    'id_metode_pembayaran' => $validated['id_metode_pembayaran'],
                    'id_user' => Auth::id(),
                    'kode_pembayaran' => 'PAY-' . now()->format('Ymd') . '-' . Str::upper(Str::random(10)),
                    'jumlah_bayar' => $validated['jumlah_bayar'],
                    'jenis_pembayaran' => $jenisPembayaran,
                    'status_pembayaran' => $statusPembayaran,
                    'tanggal_pembayaran' => now(),
                    'amount_received' => $amountReceived,
                    'amount_applied' => $amountApplied,
                    'change_amount' => $changeAmount,
                    'sumber' => 'v1',
                    'is_latest_attempt' => true,
                    'catatan' => 'Pembayaran via ' . ($metode?->nama_metode ?? '-')
                        . ' atas pesanan ' . $order->kode_pesanan,
                ]);
            }

            $order->riwayatStatus()->create([
                'id_user' => Auth::id(),
                'status_sebelumnya' => null,
                'status_selanjutnya' => 'menunggu',
                'keterangan' => 'Pesanan dibuat.',
                'tanggal_perubahan' => now(),
            ]);

            return $order;
        });

        $order->load([
            'detailPesanan.layanan.waktuLayanan',
            'detailPesanan.prosesLaundry',
            'pembayaran',
            'pembayaran.metodePembayaran',
            'pembayaran.user',
            'riwayatStatus.user',
        ]);

        // Kirim notifikasi WhatsApp via Waha (sudah setelah detailPesanan di-load)
        app(WahaService::class)->sendOrderInvoice($order);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat.',
            'data' => new OrderResource($order),
        ], 201);
    }

    public function update(UpdateOrderRequest $request, Pesanan $order)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated, $order) {
            $order = Pesanan::whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($order->status_pesanan, ['selesai', 'dibatalkan'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.',
                ], 422);
            }

            $ubahDetail = array_key_exists('detail_pesanan', $validated);

            $detailData = $ubahDetail
                ? $validated['detail_pesanan']
                : $order->detailPesanan;

            $layanans = collect();

            if ($ubahDetail) {
                $layananIds = collect($detailData)
                    ->pluck('id_layanan')
                    ->unique()
                    ->values();

                $layanans = Layanan::with('waktuLayanan')
                    ->whereIn('id_layanan', $layananIds)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id_layanan');

                if ($layanans->count() !== $layananIds->count()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Terdapat layanan yang tidak aktif atau tidak ditemukan.',
                    ], 422);
                }

                $order->load('detailPesanan.prosesLaundry.riwayatProses');

                foreach ($order->detailPesanan as $detail) {
                    $proses = $detail->prosesLaundry;

                    if (
                        !$proses
                        || $proses->status_proses !== 'menunggu'
                        || $proses->riwayatProses->isNotEmpty()
                    ) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Detail pesanan tidak dapat diubah karena proses laundry sudah berjalan.',
                        ], 422);
                    }
                }
            }

            $subtotal = 0;

            foreach ($detailData as $detail) {
                $harga = $ubahDetail
                    ? (float) $layanans->get($detail['id_layanan'])->harga
                    : (float) $detail->harga_satuan;

                $jumlah = $ubahDetail
                    ? (float) $detail['jumlah']
                    : (float) $detail->jumlah;

                $subtotal += $harga * $jumlah;
            }

            $subtotal = round($subtotal, 2);
            $diskon = round(
                (float) ($validated['diskon'] ?? $order->diskon),
                2
            );

            if ($diskon > $subtotal) {
                return response()->json([
                    'success' => false,
                    'message' => 'Diskon tidak boleh melebihi subtotal pesanan.',
                ], 422);
            }

            $totalHarga = round($subtotal - $diskon, 2);

            $totalTerbayar = (float) $order->pembayaran()
                ->where('status_pembayaran', 'berhasil')
                ->sum('jumlah_bayar');

            if ($totalHarga < $totalTerbayar) {
                return response()->json([
                    'success' => false,
                    'message' => 'Total pesanan tidak boleh lebih kecil dari jumlah pembayaran yang sudah diterima.',
                ], 422);
            }

            // Hitung ulang estimasi bila layanan dan/atau tanggal masuk berubah.
            if (!$ubahDetail) {
                $layanans = Layanan::with('waktuLayanan')
                    ->whereIn('id_layanan', $order->detailPesanan->pluck('id_layanan'))
                    ->get()
                    ->keyBy('id_layanan');
            }

            $estimasiSelesai = $this->hitungEstimasiSelesai(
                $layanans,
                $detailData,
                $validated['tanggal_masuk'] ?? $order->tanggal_masuk
            );

            $order->update([
                'nama_pelanggan' => $validated['nama_pelanggan'] ?? $order->nama_pelanggan,
                'no_hp' => $validated['no_hp'] ?? $order->no_hp,
                'alamat' => array_key_exists('alamat', $validated)
                    ? $validated['alamat']
                    : $order->alamat,
                'tanggal_masuk' => $validated['tanggal_masuk'] ?? $order->tanggal_masuk,
                'estimasi_selesai' => $estimasiSelesai,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_harga' => $totalHarga,
                'catatan' => array_key_exists('catatan', $validated)
                    ? $validated['catatan']
                    : $order->catatan,
            ]);

            if ($ubahDetail) {
                $order->detailPesanan()->delete();

                foreach ($detailData as $detail) {
                    $layanan = $layanans->get($detail['id_layanan']);

                    $detailPesanan = $order->detailPesanan()->create([
                        'id_layanan' => $layanan->id_layanan,
                        'nama_layanan' => $layanan->nama_layanan,
                        'harga_satuan' => $layanan->harga,
                        'jumlah' => $detail['jumlah'],
                        'satuan' => $layanan->jenis_layanan === 'kiloan' ? 'kg' : 'pcs',
                        'subtotal' => round(
                            (float) $layanan->harga * (float) $detail['jumlah'],
                            2
                        ),
                        'catatan' => $detail['catatan'] ?? null,
                    ]);

                    $detailPesanan->prosesLaundry()->create([
                        'status_proses' => 'menunggu',
                    ]);
                }
            }

            $order->load([
                'detailPesanan.layanan.waktuLayanan',
                'detailPesanan.prosesLaundry',
                'pembayaran',
                'pembayaran.metodePembayaran',
                'pembayaran.user',
                'riwayatStatus.user',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil diperbarui.',
                'data' => new OrderResource($order),
            ]);
        });
    }

    public function destroy(Pesanan $order)
    {
        $order->load('detailPesanan.prosesLaundry.riwayatProses');

        if ($order->pembayaran()->withTrashed()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak dapat dihapus karena sudah memiliki data pembayaran.',
            ], 422);
        }

        foreach ($order->detailPesanan as $detail) {
            $proses = $detail->prosesLaundry;

            if (
                $proses
                && (
                    $proses->status_proses !== 'menunggu'
                    || $proses->riwayatProses->isNotEmpty()
                )
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pesanan tidak dapat dihapus karena proses laundry sudah berjalan.',
                ], 422);
            }
        }

        // V1 keeps its original hard-delete contract. V2 void flows still use
        // SoftDeletes on the same model, so forceDelete() is explicit here.
        $order->forceDelete();

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dihapus.',
        ]);
    }

    public function updateStatus(Request $request, Pesanan $order)
    {
        $validated = $request->validate([
            'status_pesanan' => [
                'sometimes',
                'required_without:status_proses',
                'string',
                Rule::in(self::ORDER_STATUSES),
            ],
            'status_proses' => [
                'prohibited',
            ],
            'keterangan' => ['nullable', 'string'],
        ]);

        try {
            return DB::transaction(function () use ($validated, $order) {
                $order = Pesanan::whereKey($order->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                app(OrderStatusService::class)->apply(
                    $order,
                    $validated['status_pesanan'] ?? null,
                    $validated['status_proses'] ?? null,
                    $validated['keterangan'] ?? null,
                    Auth::id(),
                );

                $order->load([
                    'detailPesanan.layanan.waktuLayanan',
                    'detailPesanan.prosesLaundry.riwayatProses.user',
                    'pembayaran',
                    'pembayaran.metodePembayaran',
                    'pembayaran.user',
                    'riwayatStatus.user',
                    'antarJemput.kurir',
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Status pesanan berhasil diperbarui.',
                    'data' => new OrderResource($order),
                ]);
            });
        } catch (OrderTransitionException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
