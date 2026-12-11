<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DeliveryTaskResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\AntarJemput;
use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Models\RiwayatAntarJemput;
use App\Models\RiwayatProsesLaundry;
use App\Models\RiwayatStatusPesanan;
use App\Models\User;
use App\Services\Financial\FinancialMetricsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const ROLES = ['owner', 'admin', 'karyawan', 'kurir'];

    private const PENDING_DELIVERY_STATUSES = [
        'menunggu',
        'ditugaskan',
        'menuju_lokasi',
        'menuju_laundry',
        'pakaian_sampai_laundry',
        'barang_diambil',
        'barang_diantar',
    ];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $this->roleOf($user);
        $isCourier = $role === 'kurir';
        $isOwner = $role === 'owner';
        $today = today();

        $ordersQuery = $isCourier
            ? Pesanan::query()->whereRaw('1 = 0')
            : Pesanan::query();

        $tasksQuery = AntarJemput::query();
        $this->scopeTasks($request, $tasksQuery);

        $metrics = $isCourier
            ? $this->courierMetrics($request)
            : $this->operationalMetrics($ordersQuery, $tasksQuery, $user);

        $recentTasks = (clone $tasksQuery)
            ->with([
                'pesanan',
                'kurir',
                'riwayatAntarJemput' => fn($query) => $query
                    ->with('user')
                    ->latest('tanggal_perubahan')
            ])
            ->latest('id_antar_jemput')
            ->limit(5)
            ->get();

        if ($isCourier) {
            $recentTasks = $recentTasks->filter(fn($task) => $task->id_kurir === $user->id);
        }

        $activeTasks = (clone $tasksQuery)
            ->with(['pesanan', 'kurir'])
            ->whereIn('status_antar_jemput', self::PENDING_DELIVERY_STATUSES)
            ->latest('id_antar_jemput')
            ->limit(10)
            ->get();

        $completedTasks = (clone $tasksQuery)
            ->with(['pesanan', 'kurir'])
            ->where('status_antar_jemput', 'selesai')
            ->latest('tanggal_selesai')
            ->limit(10)
            ->get();

        $pickupRequests = (clone $tasksQuery)
            ->with(['pesanan', 'kurir'])
            ->where('jenis_antar_jemput', 'penjemputan')
            ->where('status_antar_jemput', 'menunggu')
            ->latest('id_antar_jemput')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'role' => $role,
                'metrics' => $metrics,
                'charts' => [
                    'revenue' => $isCourier
                        ? ['categories' => [], 'orders' => [], 'revenue' => []]
                        : $this->revenueChart($request),
                    'payment_methods' => $isCourier
                        ? []
                        : $this->paymentMethods(),
                    'expenses' => $isCourier
                        ? []
                        : $this->expenseBreakdown(),
                ],
                'recent' => [
                    'orders' => $isCourier
                        ? []
                        : OrderResource::collection(
                            (clone $ordersQuery)
                                ->with([
                                    'detailPesanan.layanan.waktuLayanan',
                                    'pembayaran',
                                    'pembayaran.metodePembayaran',
                                    'pembayaran.user',
                                    'riwayatStatus.user',
                                    'antarJemput.kurir',
                                ])
                                ->latest('tanggal_masuk')
                                ->limit(10)
                                ->get()
                        )->resolve($request),
                    'delivery_tasks' => DeliveryTaskResource::collection($recentTasks)->resolve($request),
                    'activities' => $this->recentActivities($request, $isCourier),
                ],
                'laundry' => [
                    'queue' => $isCourier ? [] : $this->laundryQueue($ordersQuery),
                ],
                // Blok eksekutif: retensi & layanan terlaris khusus owner; layanan terlaris & piutang juga untuk admin (PRD 3 & 5.2).
                'owner' => in_array($role, ['owner', 'admin']) ? [
                    'top_services' => $isOwner ? $this->topServices() : null,
                    'retention' => $isOwner ? $this->customerRetention() : null,
                    'pendapatan' => $isOwner ? FinancialMetricsService::netServiceRevenue() : null,
                    'expenses' => $isOwner ? FinancialMetricsService::totalExpenses(null, $today->copy()->startOfMonth(), $today->copy()->endOfMonth()) : null,
                    'unpaid' => $isOwner ? $this->unpaidTracking() : null,
                ] : null,
                'delivery' => [
                    'active_tasks' => DeliveryTaskResource::collection($activeTasks)->resolve($request),
                    'history' => DeliveryTaskResource::collection($completedTasks)->resolve($request),
                    'pickup_requests' => DeliveryTaskResource::collection($pickupRequests)->resolve($request),
                    'landing_requests' => $isCourier
                        ? []
                        : DeliveryTaskResource::collection(
                            (clone $tasksQuery)
                                ->with(['pesanan', 'kurir'])
                                ->where('sumber', 'landing')
                                ->where('status_antar_jemput', 'menunggu_verifikasi')
                                ->latest('id_antar_jemput')
                                ->limit(10)
                                ->get()
                        )->resolve($request),
                ],
            ],
        ]);
    }

    private function roleOf(User $user): string
    {
        foreach (self::ROLES as $role) {
            if ($user->hasRole($role)) {
                return $role;
            }
        }

        return 'user';
    }

    /** @param Builder<AntarJemput> $query */
    private function scopeTasks(Request $request, Builder $query): void
    {
        if (!$request->user()->hasRole('kurir')) {
            return;
        }

        $query->where(function ($query) use ($request) {
            $query->where('id_kurir', $request->user()->id)
                ->orWhere(function ($query) {
                    $query->whereNull('id_kurir')
                        ->where('status_antar_jemput', 'menunggu');
                });
        });
    }

    /**
     * @param Builder<Pesanan> $ordersQuery
     * @param Builder<AntarJemput> $tasksQuery
     */
    private function operationalMetrics(
        Builder $ordersQuery,
        Builder $tasksQuery,
        User $user,
    ): array {
        $role = $this->roleOf($user);
        $today = today();

        // Metrik ini hanya dipanggil untuk owner, admin, dan karyawan.
        // Informasi finansial hanya dibuka untuk owner/admin.
        $isOwnerOrAdmin = in_array($role, ['owner', 'admin']);

        $totalOrders = (clone $ordersQuery)->count();
        $completedOrders = (clone $ordersQuery)
            ->where('status_pesanan', 'selesai')
            ->count();
        $newOrdersToday = (clone $ordersQuery)
            ->whereDate('tanggal_masuk', $today)
            ->count();
        $doneToday = (clone $ordersQuery)
            ->whereDate('tanggal_selesai', $today)
            ->count();

        $revenue = 0;
        $expenses = 0;
        $unpaid = 0;

        if ($isOwnerOrAdmin) {
            // Single source of truth: revenue akrual dari pesanan selesai,
            // piutang dihitung dari amount_applied pembayaran sah, dan beban
            // hanya pengeluaran aktif yang belum dihapus.
            $revenue = FinancialMetricsService::netServiceRevenue();
            $unpaid = FinancialMetricsService::receivables();
            $expenses = FinancialMetricsService::totalExpenses(
                null,
                $today->copy()->startOfMonth(),
                $today->copy()->endOfMonth(),
            );
        }

        // Metrik antrean mengikuti status pesanan yang dipakai daftar antrean
        // dan katalog Core V2, bukan tabel proses yang bisa tertinggal.
        $queueWashing = (int) (clone $ordersQuery)->where('status_pesanan', 'menunggu')->count();
        $washingInProgress = (int) (clone $ordersQuery)->where('status_pesanan', 'diproses')->count();
        $finishing = (int) (clone $ordersQuery)
            ->where('status_pesanan', 'finishing')
            ->count();
        $readyForPickup = (int) (clone $ordersQuery)
            ->where('status_pesanan', 'siap_diambil')
            ->count();

        $activeEmployees = (int) User::role('karyawan')->where('status', 'active')->count();
        $activeCouriers = (int) User::role('kurir')->where('status', 'active')->count();

        $waitingCourier = (int) (clone $tasksQuery)
            ->where('status_antar_jemput', 'menunggu')
            ->count();
        $pendingPickups = (int) (clone $tasksQuery)
            ->where('jenis_antar_jemput', 'penjemputan')
            ->whereNotIn('status_antar_jemput', ['selesai', 'gagal'])
            ->count();
        $onDelivery = (int) (clone $tasksQuery)
            ->where('jenis_antar_jemput', 'pengantaran')
            ->whereNotIn('status_antar_jemput', ['selesai', 'gagal'])
            ->count();
        $completedDeliveriesToday = (int) (clone $tasksQuery)
            ->where('jenis_antar_jemput', 'pengantaran')
            ->where('status_antar_jemput', 'selesai')
            ->whereDate('tanggal_selesai', $today)
            ->count();

        return [
            'totalOrders' => (int) $totalOrders,
            'completedOrders' => (int) $completedOrders,
            'revenue' => round($revenue, 2),
            'expenses' => round($expenses, 2),
            'activeEmployees' => $activeEmployees,
            'activeCouriers' => $activeCouriers,
            'pendingPickups' => $pendingPickups,
            'newOrdersToday' => (int) $newOrdersToday,
            'queueWashing' => $queueWashing,
            'washingInProgress' => $washingInProgress,
            'finishing' => $finishing,
            'readyForPickup' => $readyForPickup,
            'doneToday' => (int) $doneToday,
            'unpaid' => round($unpaid, 2),
            'waitingCourier' => $waitingCourier,
            'onDelivery' => $onDelivery,
            'completedDeliveriesToday' => $completedDeliveriesToday,
        ];
    }

    private function courierMetrics(Request $request): array
    {
        $userId = $request->user()->id;
        $today = today();
        $base = AntarJemput::where('id_kurir', $userId);

        return [
            'totalOrders' => 0,
            'completedOrders' => 0,
            'revenue' => 0,
            'expenses' => 0,
            'activeEmployees' => 0,
            'activeCouriers' => 0,
            'pendingPickups' => 0,
            'newOrdersToday' => 0,
            'queueWashing' => 0,
            'washingInProgress' => 0,
            'finishing' => 0,
            'readyForPickup' => 0,
            'doneToday' => 0,
            'unpaid' => 0,
            'waitingCourier' => (int) AntarJemput::whereNull('id_kurir')
                ->where('status_antar_jemput', 'menunggu')
                ->count(),
            'onDelivery' => (int) (clone $base)
                ->where('jenis_antar_jemput', 'pengantaran')
                ->whereNotIn('status_antar_jemput', ['selesai', 'gagal'])
                ->count(),
            'myTasks' => (int) (clone $base)
                ->whereNotIn('status_antar_jemput', ['selesai', 'gagal'])
                ->count(),
            'myCompletedToday' => (int) (clone $base)
                ->where('status_antar_jemput', 'selesai')
                ->whereDate('tanggal_selesai', $today)
                ->count(),
        ];
    }

    private function revenueChart(Request $request): array
    {
        $period = $request->query('period', '7d');

        if ($period === 'month') {
            $start = now()->startOfMonth();
            $days = now()->day;
            $label = 'Bulan Ini';
        } elseif ($period === '30d') {
            $start = now()->startOfDay()->subDays(29);
            $days = 30;
            $label = '30 Hari';
        } else {
            $period = '7d';
            $start = now()->startOfDay()->subDays(6);
            $days = 7;
            $label = '7 Hari';
        }

        $categories = [];
        $orders = [];
        $revenue = [];

        $rows = Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->whereNull('void_at')
            ->whereDate('tanggal_pembayaran', '>=', $start->toDateString())
            ->whereDate('tanggal_pembayaran', '<=', $start->copy()->addDays($days - 1)->toDateString())
            ->selectRaw('DATE(tanggal_pembayaran) as day, COALESCE(SUM(amount_received - change_amount), 0) as net')
            ->groupBy('day')
            ->pluck('net', 'day');

        $ordersPerDay = Pesanan::query()
            ->whereDate('tanggal_masuk', '>=', $start->toDateString())
            ->whereDate('tanggal_masuk', '<=', $start->copy()->addDays($days - 1)->toDateString())
            ->selectRaw('DATE(tanggal_masuk) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        for ($offset = 0; $offset < $days; $offset += 1) {
            $date = $start->copy()->addDays($offset);
            $key = $date->toDateString();

            $categories[] = $period === 'month'
                ? (string) $date->day
                : $date->isoFormat('D MMM');
            $orders[] = (int) ($ordersPerDay[$key] ?? 0);
            $revenue[] = round((float) ($rows[$key] ?? 0), 2);
        }

        return [
            'id' => $period,
            'label' => $label,
            'categories' => $categories,
            'orders' => $orders,
            'revenue' => $revenue,
        ];
    }

    private function paymentMethods(): array
    {
        // Rekap metode pembayaran memakai kas aktual (amount_received - change)
        // dari pembayaran sah, sesuai FinancialMetricsService.
        $breakdown = FinancialMetricsService::paymentMethodBreakdown();

        return array_map(fn (array $row) => [
            'id' => $row['id'],
            'label' => $row['nama_metode'],
            'kode' => $row['kode'],
            'amount' => $row['amount'],
            'transactions' => $row['transactions'],
        ], $breakdown['methods']);
    }

    private function laundryQueue(Builder $ordersQuery): array
    {
        return (clone $ordersQuery)
            ->with('detailPesanan')
            ->whereIn('status_pesanan', [
                'menunggu',
                'diproses',
                'finishing',
                'siap_diambil',
            ])
            ->latest('tanggal_masuk')
            ->limit(10)
            ->get()
            ->map(fn($order) => [
                'id_pesanan' => $order->id_pesanan,
                'kode_pesanan' => $order->kode_pesanan,
                'pelanggan' => [
                    'nama' => $order->nama_pelanggan,
                    'no_hp' => $order->no_hp,
                ],
                'tanggal_masuk' => $order->tanggal_masuk?->toIso8601String(),
                'estimasi_selesai' => $order->estimasi_selesai?->toIso8601String(),
                'status_pesanan' => $order->status_pesanan,
                'layanan' => $order->detailPesanan->first()?->nama_layanan ?? '-',
                'jumlah_layanan' => $order->detailPesanan->count(),
                'total_jumlah' => (float) $order->detailPesanan->sum('jumlah'),
                'satuan' => $order->detailPesanan->first()?->satuan ?? '',
            ])
            ->values()
            ->all();
    }

    private function expenseBreakdown(): array
    {
        $items = Pengeluaran::query()
            ->whereNull('deleted_at')
            ->where('status_pengeluaran', 'berlaku')
            ->whereMonth('tanggal', today()->month)
            ->whereYear('tanggal', today()->year)
            ->selectRaw('kategori, SUM(jumlah) as total')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        $grandTotal = (float) $items->sum('total');

        return $items
            ->map(fn($item, int $index) => [
                'id' => 'expense-' . ($index + 1),
                'label' => $item->kategori,
                'amount' => round((float) $item->total, 2),
                'percentage' => $grandTotal > 0
                    ? (int) round(((float) $item->total / $grandTotal) * 100)
                    : 0,
            ])
            ->values()
            ->all();
    }

    private function topServices(): array
    {
        return DetailPesanan::query()
            ->whereHas('pesanan', fn ($query) => $query->where('status_pesanan', 'selesai'))
            ->selectRaw('nama_layanan, COUNT(*) as total, SUM(subtotal) as revenue')
            ->groupBy('nama_layanan')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'label' => $row->nama_layanan,
                'total' => (int) $row->total,
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->all();
    }

    private function customerRetention(): array
    {
        // Tidak ada tabel pelanggan; identitas pelanggan memakai no_hp.
        $groups = Pesanan::query()
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->whereNotNull('no_hp')
            ->selectRaw('no_hp, COUNT(*) as total')
            ->groupBy('no_hp')
            ->pluck('total', 'no_hp');

        $totalCustomers = $groups->count();
        $returning = $groups->filter(fn ($total) => $total > 1)->count();

        return [
            'total_customers' => $totalCustomers,
            'new_customers' => $totalCustomers - $returning,
            'returning_customers' => $returning,
            'retention_rate' => $totalCustomers > 0
                ? round(($returning / $totalCustomers) * 100, 2)
                : 0,
        ];
    }

    private function unpaidTracking(): array
    {
        // M3: pakai amount_applied (alokasi tagihan), bukan jumlah_bayar mentah,
        // dan hanya pembayaran sah (berhasil, bukan void) agar kembalian tidak
        // dihitung sebagai pelunasan.
        $paid = Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->whereNull('void_at')
            ->selectRaw('id_pesanan, SUM(amount_applied) as total')
            ->groupBy('id_pesanan')
            ->pluck('total', 'id_pesanan');

        /** @var \Illuminate\Database\Eloquent\Collection<int, Pesanan> $orders */
        $orders = Pesanan::query()
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->latest('tanggal_masuk')
            ->get();

        $unpaid = $orders
            ->map(function (Pesanan $order) use ($paid) {
                $dibayar = (float) ($paid[$order->id_pesanan] ?? 0);
                $sisa = (float) $order->total_harga - $dibayar;

                return [
                    'kode_pesanan' => $order->kode_pesanan,
                    'nama_pelanggan' => $order->nama_pelanggan,
                    'no_hp' => $order->no_hp,
                    'total_tagihan' => round((float) $order->total_harga, 2),
                    'sudah_dibayar' => round($dibayar, 2),
                    'sisa_tagihan' => round($sisa, 2),
                    'tanggal_masuk' => $order->tanggal_masuk?->toDateString(),
                ];
            })
            ->filter(fn ($row) => $row['sisa_tagihan'] > 0)
            ->values();

        return [
            'total_unpaid' => round((float) $unpaid->sum('sisa_tagihan'), 2),
            'count' => $unpaid->count(),
            'list' => $unpaid->take(10)->all(),
        ];
    }

    private function recentActivities(Request $request, bool $isCourier): array
    {
        $activities = collect();
        if (!$isCourier) {
            $activities = $activities->concat(
                RiwayatStatusPesanan::with(['user.roles', 'pesanan'])
                    ->latest('tanggal_perubahan')
                    ->limit(5)
                    ->get()
                    ->map(fn($item) => [
                        'id' => 'status-' . $item->id_riwayat_status_pesanan,
                        'type' => 'order',
                        'title' => 'Status pesanan ' . ($item->pesanan?->kode_pesanan ?? '-') . ' diperbarui',
                        'description' => $item->status_sebelumnya . ' → ' . $item->status_selanjutnya,
                        'user' => $item->user?->name,
                        'role' => $item->user?->roles->first()?->name,
                        'time' => $item->tanggal_perubahan?->toIso8601String(),
                    ])
            );

            $activities = $activities->concat(
                RiwayatProsesLaundry::with(['user.roles', 'prosesLaundry.detailPesanan.pesanan'])
                    ->latest('tanggal_perubahan')
                    ->limit(5)
                    ->get()
                    ->map(fn($item) => [
                        'id' => 'process-' . $item->id_riwayat_proses_laundry,
                        'type' => 'process',
                        'title' => 'Proses laundry '
                            . ($item->prosesLaundry?->detailPesanan?->pesanan?->kode_pesanan ?? '-')
                            . ' diperbarui',
                        'description' => $item->status_sebelumnya . ' → ' . $item->status_selanjutnya,
                        'user' => $item->user?->name,
                        'role' => $item->user?->roles->first()?->name,
                        'time' => $item->tanggal_perubahan?->toIso8601String(),
                    ])
            );

            $activities = $activities->concat(
                Pembayaran::with(['user.roles', 'pesanan'])
                    ->latest('tanggal_pembayaran')
                    ->limit(5)
                    ->get()
                    ->map(fn($item) => [
                        'id' => 'payment-' . $item->id_pembayaran,
                        'type' => 'payment',
                        'title' => 'Pembayaran ' . ($item->pesanan?->kode_pesanan ?? '-') . ' dicatat',
                        'description' => $item->kode_pembayaran . ' · ' . $item->status_pembayaran,
                        'user' => $item->user?->name,
                        'role' => $item->user?->roles->first()?->name,
                        'time' => $item->tanggal_pembayaran?->toIso8601String(),
                    ])
            );
        }

        $deliveryHistory = RiwayatAntarJemput::with(['user.roles', 'antarJemput.pesanan']);

        if ($isCourier) {
            $deliveryHistory
                ->whereHas(
                    'antarJemput',
                    fn($query) => $query->where('id_kurir', $request->user()->id)
                )
                // Riwayat verifikasi sengaja tidak ditampilkan ke kurir.
                ->where(function ($query) {
                    $query->whereNull('status_sebelumnya')
                        ->orWhere('status_sebelumnya', '!=', 'menunggu_verifikasi');
                })
                ->where(function ($query) {
                    $query->whereNull('status_selanjutnya')
                        ->orWhere('status_selanjutnya', '!=', 'menunggu_verifikasi');
                });
        }

        $activities = $activities->concat(
            $deliveryHistory
                ->latest('tanggal_perubahan')
                ->limit(5)
                ->get()
                ->map(function ($item) {
                    $task = $item->antarJemput;
                    $jenis = $task?->jenis_antar_jemput === 'penjemputan' ? 'jemput' : 'antar';
                    $referensi = $task?->pesanan?->kode_pesanan
                        ?: ($task ? "AJ-{$task->id_antar_jemput}" : '-');

                    return [
                        'id' => 'delivery-' . $item->id_riwayat_antar_jemput,
                        'type' => 'delivery',
                        'title' => "Tugas {$jenis} {$referensi} diperbarui",
                        'description' => $item->status_sebelumnya . ' → ' . $item->status_selanjutnya,
                        'user' => $item->user?->name,
                        'role' => $item->user?->roles->first()?->name,
                        'time' => $item->tanggal_perubahan?->toIso8601String(),
                    ];
                })
        );

        return $activities
            ->filter(fn($item) => $item['time'] !== null)
            ->sortByDesc(fn($item) => Carbon::parse($item['time'])->timestamp)
            ->take(8)
            ->values()
            ->all();
    }
}
