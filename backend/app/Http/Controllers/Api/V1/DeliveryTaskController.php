<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\OrderTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Delivery\AssignCourierRequest;
use App\Http\Requests\Api\V1\Delivery\StoreDeliveryTaskRequest;
use App\Http\Requests\Api\V1\Delivery\UpdateDeliveryStatusRequest;
use App\Http\Resources\Api\V1\DeliveryTaskResource;
use App\Models\AntarJemput;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\Order\OrderStatusFlow;
use App\Services\Order\OrderStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeliveryTaskController extends Controller
{
    private const TRANSITIONS = [
        'menunggu_verifikasi' => ['menunggu', 'gagal'],
        'menunggu' => ['ditugaskan', 'gagal'],
        // Pickup and delivery use different transition maps; these are the
        // shared edges only. Type-specific validation below closes invalid paths.
        'ditugaskan' => ['menuju_lokasi', 'gagal'],
        'menuju_lokasi' => ['barang_diambil', 'barang_diantar', 'gagal'],
        'barang_diambil' => ['menuju_laundry', 'gagal'],
        'menuju_laundry' => ['pakaian_sampai_laundry', 'gagal'],
        'pakaian_sampai_laundry' => ['selesai', 'gagal'],
        'barang_diantar' => ['selesai', 'gagal'],
        'selesai' => [],
        'gagal' => [],
    ];

    private function relations(): array
    {
        return [
            'pesanan',
            'kurir',
            'riwayatAntarJemput' => fn ($query) => $query
                ->with('user')
                ->latest('tanggal_perubahan'),
        ];
    }

    private function loadRelations(AntarJemput $task): AntarJemput
    {
        return $task->load($this->relations());
    }

    private function scopeForUser(Request $request, Builder $query): Builder
    {
        if ($request->user()->hasRole('kurir')) {
            $query->where(function ($query) use ($request) {
                $query->where('id_kurir', $request->user()->id)
                    ->orWhere(function ($query) {
                        $query->whereNull('id_kurir')
                            ->where('status_antar_jemput', 'menunggu');
                    });
            });
        }

        return $query;
    }

    /**
     * Kurir dan Karyawan boleh mengubah status tugas;
     * Owner dan Admin dilarang total.
     */
    private function ensureCanAccess(
        Request $request,
        AntarJemput $task,
        bool $allowUnassigned = false
    ): void {
        $user = $request->user();

        // Owner dan Admin tidak boleh mengubah status delivery.
        if ($user->hasRole('owner') || $user->hasRole('admin')) {
            abort(403, 'Anda tidak berwenang mengubah status delivery.');
        }

        if (!$user->hasRole('kurir') && !$user->hasRole('karyawan')) {
            return;
        }

        if (
            $allowUnassigned
            && $task->id_kurir === null
            && $task->status_antar_jemput === 'menunggu'
        ) {
            return;
        }

        abort_if(
            (int) $task->id_kurir !== (int) $user->id,
            403,
            'Anda hanya dapat mengakses tugas milik Anda.'
        );
    }

    public function index(Request $request)
    {
        $query = $this->scopeForUser($request, AntarJemput::with($this->relations()));

        $query->when($request->filled('search'), function ($query) use ($request) {
            $search = $request->input('search');

            $query->where(function ($query) use ($search) {
                $query->where('alamat_tujuan', 'like', "%{$search}%")
                    ->orWhereHas('pesanan', function ($query) use ($search) {
                        $query->where('kode_pesanan', 'like', "%{$search}%")
                            ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                            ->orWhere('no_hp', 'like', "%{$search}%");
                    });
            });
        });

        $query->when($request->filled('status'), function ($query) use ($request) {
            $query->where('status_antar_jemput', $request->input('status'));
        });

        $query->when($request->filled('jenis'), function ($query) use ($request) {
            $query->where('jenis_antar_jemput', $request->input('jenis'));
        });

        $query->when($request->filled('id_kurir'), function ($query) use ($request) {
            $query->where('id_kurir', $request->input('id_kurir'));
        });

        if ($request->boolean('unassigned')) {
            $query->whereNull('id_kurir');
        }

        if ($request->boolean('assigned')) {
            $query->whereNotNull('id_kurir');
        }

        $query->when($request->filled('tanggal_mulai') || $request->filled('tanggal_selesai'), function ($query) use ($request) {
            // Tugas kurir aktif tetap ikut lewat include_active sehingga tidak
            // hilang hanya karena jadwalnya di luar rentang tanggal.
            $includeActive = $request->boolean('include_active');

            $query->where(function ($query) use ($request, $includeActive) {
                $query->where(function ($query) use ($request) {
                    if ($request->filled('tanggal_mulai')) {
                        $query->whereDate('jadwal', '>=', $request->input('tanggal_mulai'));
                    }

                    if ($request->filled('tanggal_selesai')) {
                        $query->whereDate('jadwal', '<=', $request->input('tanggal_selesai'));
                    }
                });

                if ($includeActive) {
                    $query->orWhereNotIn('status_antar_jemput', ['selesai', 'gagal']);
                }
            });
        });

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return DeliveryTaskResource::collection(
            $query->latest('id_antar_jemput')->paginate($perPage)->withQueryString()
        );
    }

    public function show(Request $request, AntarJemput $deliveryTask): DeliveryTaskResource
    {
        $this->ensureCanAccess($request, $deliveryTask, true);

        return new DeliveryTaskResource($this->loadRelations($deliveryTask));
    }

    public function store(StoreDeliveryTaskRequest $request)
    {
        $validated = $request->validated();

        $status = empty($validated['id_kurir']) ? 'menunggu' : 'ditugaskan';

        $task = DB::transaction(function () use ($validated, $status) {
            $task = AntarJemput::create([
                'id_pesanan' => $validated['id_pesanan'],
                'id_kurir' => $validated['id_kurir'] ?? null,
                'jenis_antar_jemput' => $validated['jenis_antar_jemput'],
                'status_antar_jemput' => $status,
                'alamat_tujuan' => $validated['alamat_tujuan'],
                'nama_penerima' => $validated['nama_penerima'] ?? null,
                'no_hp_penerima' => $validated['no_hp_penerima'] ?? null,
                'jadwal' => $validated['jadwal'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $task->riwayatAntarJemput()->create([
                'id_user' => Auth::id(),
                'status_sebelumnya' => null,
                'status_selanjutnya' => $status,
                'keterangan' => 'Permintaan antar-jemput dibuat.',
                'tanggal_perubahan' => now(),
            ]);

            return $task;
        });

        return (new DeliveryTaskResource($this->loadRelations($task)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Kurir mengambil tugas yang masih menunggu.
     */
    public function accept(Request $request, AntarJemput $deliveryTask): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->hasRole('kurir'), 403, 'Hanya kurir yang dapat menerima tugas.');
        abort_if(
            $deliveryTask->status_antar_jemput !== 'menunggu',
            422,
            'Tugas ini tidak lagi menunggu kurir.'
        );
        abort_if(
            $deliveryTask->id_kurir !== null
                && (int) $deliveryTask->id_kurir !== (int) $user->id,
            422,
            'Tugas ini sudah ditugaskan ke kurir lain.'
        );

        DB::transaction(function () use ($deliveryTask, $user) {
            $task = AntarJemput::whereKey($deliveryTask->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $task->status_antar_jemput !== 'menunggu'
                    || ($task->id_kurir !== null && (int) $task->id_kurir !== (int) $user->id),
                422,
                'Tugas ini sudah diterima kurir lain.'
            );

            $task->update([
                'id_kurir' => $user->id,
                'status_antar_jemput' => 'ditugaskan',
            ]);

            $task->riwayatAntarJemput()->create([
                'id_user' => $user->id,
                'status_sebelumnya' => 'menunggu',
                'status_selanjutnya' => 'ditugaskan',
                'keterangan' => 'Kurir menerima tugas.',
                'tanggal_perubahan' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Tugas diterima. Status berubah menjadi proses antar.',
            'data' => new DeliveryTaskResource($this->loadRelations($deliveryTask->refresh())),
        ]);
    }

    /**
     * Selesaikan pesanan otomatis ketika tugas pengantaran selesai.
     *
     * Penyelesaian wajib melewati state machine yang sama dengan
     * OrderController::updateStatus agar status proses, riwayat, dan
     * completed_at tetap konsisten.
     */
    private function completeOrder(AntarJemput $deliveryTask): bool
    {
        if ($deliveryTask->jenis_antar_jemput !== 'pengantaran' || $deliveryTask->id_pesanan === null) {
            return false;
        }

        $order = Pesanan::whereKey($deliveryTask->id_pesanan)
            ->lockForUpdate()
            ->firstOrFail();

        if ($order->status_pesanan === 'selesai') {
            return false;
        }

        if ($order->status_pesanan === 'dibatalkan') {
            throw new OrderTransitionException(
                'Pesanan sudah dibatalkan dan tidak dapat diselesaikan melalui pengantaran.'
            );
        }

        /** @var OrderStatusFlow $flow */
        $flow = app(OrderStatusFlow::class);

        if (!$flow->canChangeMain($order->status_pesanan, 'selesai')) {
            throw new OrderTransitionException(
                'Pesanan belum siap diantar. Selesaikan proses laundry dan tandai siap diambil terlebih dahulu.'
            );
        }

        app(OrderStatusService::class)->apply(
            $order,
            'selesai',
            null,
            'Pesanan selesai diantar oleh kurir.',
            Auth::id(),
        );

        return true;
    }

    /**
     * Karyawan memverifikasi permintaan dari landing page agar bisa ditugaskan ke kurir.
     */
    public function verify(Request $request, AntarJemput $deliveryTask): JsonResponse
    {
        abort_unless(
            $deliveryTask->status_antar_jemput === 'menunggu_verifikasi',
            422,
            'Permintaan ini sudah diverifikasi atau ditolak.'
        );

        DB::transaction(function () use ($deliveryTask) {
            $task = AntarJemput::whereKey($deliveryTask->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $task->status_antar_jemput !== 'menunggu_verifikasi',
                422,
                'Permintaan ini sudah diproses pengguna lain.'
            );

            $task->update(['status_antar_jemput' => 'menunggu']);

            $task->riwayatAntarJemput()->create([
                'id_user' => Auth::id(),
                'status_sebelumnya' => 'menunggu_verifikasi',
                'status_selanjutnya' => 'menunggu',
                'keterangan' => 'Permintaan landing diverifikasi.',
                'tanggal_perubahan' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Permintaan diverifikasi. Tugas sekarang menunggu kurir.',
            'data' => new DeliveryTaskResource($this->loadRelations($deliveryTask->refresh())),
        ]);
    }

    /**
     * Karyawan menolak permintaan landing yang datanya tidak valid.
     */
    public function reject(Request $request, AntarJemput $deliveryTask): JsonResponse
    {
        abort_unless(
            $deliveryTask->status_antar_jemput === 'menunggu_verifikasi',
            422,
            'Permintaan ini sudah diverifikasi atau ditolak.'
        );

        $validated = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($deliveryTask, $validated) {
            $task = AntarJemput::whereKey($deliveryTask->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $task->status_antar_jemput !== 'menunggu_verifikasi',
                422,
                'Permintaan ini sudah diproses pengguna lain.'
            );

            $task->update([
                'status_antar_jemput' => 'gagal',
                'tanggal_selesai' => now(),
            ]);

            $task->riwayatAntarJemput()->create([
                'id_user' => Auth::id(),
                'status_sebelumnya' => 'menunggu_verifikasi',
                'status_selanjutnya' => 'gagal',
                'keterangan' => $validated['keterangan'] ?? 'Permintaan landing ditolak.',
                'tanggal_perubahan' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Permintaan ditolak.',
            'data' => new DeliveryTaskResource($this->loadRelations($deliveryTask->refresh())),
        ]);
    }

    public function assign(AssignCourierRequest $request, AntarJemput $deliveryTask): JsonResponse
    {
        $newCourier = $request->validated('id_kurir');

        if ($newCourier !== null && (int) $deliveryTask->id_kurir === (int) $newCourier) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas sudah ditugaskan ke kurir tersebut.',
            ], 422);
        }

        if (
            !in_array($deliveryTask->status_antar_jemput, ['menunggu', 'ditugaskan'], true)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Kurir tidak dapat diubah karena tugas sudah berjalan atau selesai.',
            ], 422);
        }

        $statusLama = $deliveryTask->status_antar_jemput;
        $isLandingPickup = $deliveryTask->sumber === 'landing'
            && $deliveryTask->jenis_antar_jemput === 'penjemputan';

        if ($newCourier === null) {
            $statusBaru = 'menunggu';
        } elseif ($statusLama === 'menunggu') {
            // Assignment/acceptance records the business state DITERIMA_KURIR.
            // The courier alone starts the trip with menuju_lokasi.
            $statusBaru = 'ditugaskan';
        } else {
            $statusBaru = 'ditugaskan';
        }

        $kurir = $newCourier !== null ? User::find($newCourier) : null;
        $keterangan = $kurir
            ? "Kurir ditugaskan: {$kurir->name}. Tugas diterima kurir."
            : 'Penugasan kurir dibatalkan.';

        DB::transaction(function () use (
            $deliveryTask,
            $newCourier,
            $statusLama,
            $statusBaru,
            $keterangan
        ) {
            $deliveryTask->update([
                'id_kurir' => $newCourier,
                'status_antar_jemput' => $statusBaru,
            ]);

            $deliveryTask->riwayatAntarJemput()->create([
                'id_user' => Auth::id(),
                'status_sebelumnya' => $statusLama,
                'status_selanjutnya' => $statusBaru,
                'keterangan' => $keterangan,
                'tanggal_perubahan' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Penugasan kurir berhasil diperbarui.',
            'data' => new DeliveryTaskResource($this->loadRelations($deliveryTask->refresh())),
        ]);
    }

    public function updateStatus(
        UpdateDeliveryStatusRequest $request,
        AntarJemput $deliveryTask
    ): JsonResponse {
        $this->ensureCanAccess($request, $deliveryTask);

        $validated = $request->validated();
        $statusBaru = $validated['status_antar_jemput'];
        $statusLama = $deliveryTask->status_antar_jemput;

        if ($statusLama === $statusBaru) {
            return response()->json([
                'success' => false,
                'message' => 'Status tugas sudah menggunakan status tersebut.',
            ], 422);
        }

        if (!in_array($statusBaru, self::TRANSITIONS[$statusLama] ?? [], true)) {
            return response()->json([
                'success' => false,
                'message' => "Status tidak dapat diubah dari {$statusLama} ke {$statusBaru}.",
            ], 422);
        }

        if ($statusBaru === 'ditugaskan' && $deliveryTask->id_kurir === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tugaskan kurir terlebih dahulu.',
            ], 422);
        }

        if ($deliveryTask->jenis_antar_jemput === 'penjemputan') {
            $pickupStatuses = ['barang_diambil', 'menuju_laundry', 'pakaian_sampai_laundry'];

            if ($statusBaru === 'barang_diantar') {
                return response()->json([
                    'success' => false,
                    'message' => 'Status barang diantar hanya untuk tugas pengantaran.',
                ], 422);
            }

            if ($statusBaru === 'selesai' && $statusLama !== 'pakaian_sampai_laundry') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tugas penjemputan baru selesai setelah barang diserahkan ke laundry.',
                ], 422);
            }
        } elseif ($deliveryTask->jenis_antar_jemput === 'pengantaran') {
            if (in_array($statusBaru, ['barang_diambil', 'menuju_laundry', 'pakaian_sampai_laundry'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status ini hanya untuk tugas penjemputan.',
                ], 422);
            }
        }

        $orderSelesai = false;

        try {
            DB::transaction(function () use (
                $deliveryTask,
                $validated,
                $statusLama,
                $statusBaru,
                &$orderSelesai
            ) {
                $deliveryTask->update([
                    'status_antar_jemput' => $statusBaru,
                    'tanggal_selesai' => $statusBaru === 'selesai'
                        ? now()
                        : $deliveryTask->tanggal_selesai,
                ]);

                $deliveryTask->riwayatAntarJemput()->create([
                    'id_user' => Auth::id(),
                    'status_sebelumnya' => $statusLama,
                    'status_selanjutnya' => $statusBaru,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'tanggal_perubahan' => now(),
                ]);

                if ($statusBaru === 'selesai') {
                    $orderSelesai = $this->completeOrder($deliveryTask);
                }
            });
        } catch (OrderTransitionException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $orderSelesai
                ? 'Status tugas berhasil diperbarui. Pesanan otomatis ditandai selesai.'
                : 'Status tugas berhasil diperbarui.',
            'data' => new DeliveryTaskResource($this->loadRelations($deliveryTask->refresh())),
        ]);
    }

    public function couriers(): JsonResponse
    {
        $couriers = User::role('kurir')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'no_hp'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'no_hp' => $user->no_hp,
            ]);

        return response()->json(['data' => $couriers]);
    }
}
