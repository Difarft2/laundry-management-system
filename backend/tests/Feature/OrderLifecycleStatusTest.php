<?php

namespace Tests\Feature;

use App\Models\AntarJemput;
use App\Models\Pesanan;
use App\Models\ProsesLaundry;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * Mengunci alur status pesanan yang disederhanakan:
 * menunggu → diproses → finishing → siap_diambil → selesai.
 *
 * Fokus test:
 * - finishing tidak boleh melompat ke selesai;
 * - penyelesaian proses laundry menghasilkan siap_diambil;
 * - pengantaran hanya untuk pesanan siap_diambil;
 * - penyelesaian pengantaran memakai state machine dan menyinkronkan proses;
 * - RBAC status dan delivery tetap sesuai matriks peran.
 */
final class OrderLifecycleStatusTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setClock('2026-12-11 09:00:00');
        $this->seedMasterData();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createOrder(): Pesanan
    {
        return $this->orderWithLines([
            ['harga' => 100000, 'jumlah' => 1, 'satuan' => 'kg'],
        ], [
            'nama_pelanggan' => 'Pelanggan Alur',
            'no_hp' => '081200000123',
            'alamat' => 'Jl. Alur No. 1',
        ])->fresh();
    }

    private function patchOrderStatus(Pesanan $order, array $payload)
    {
        return $this->actingAs($this->userWithRole('karyawan'), 'sanctum')
            ->patchJson('/api/v1/orders/'.$order->id_pesanan.'/status', $payload);
    }

    private function moveToSiapDiambil(Pesanan $order): void
    {
        $this->patchOrderStatus($order, ['status_pesanan' => 'diproses'])->assertSuccessful();
        $this->patchOrderStatus($order, ['status_pesanan' => 'siap_diambil'])->assertSuccessful();
    }

    private function processStatuses(Pesanan $order): array
    {
        $detailIds = $order->detailPesanan()->pluck('id_detail_pesanan')->all();

        return ProsesLaundry::whereIn('id_detail_pesanan', $detailIds)
            ->pluck('status_proses')
            ->unique()
            ->values()
            ->all();
    }

    public function test_completion_process_sets_ready_for_pickup_and_does_not_complete_order(): void
    {
        $order = $this->createOrder();

        $this->patchOrderStatus($order, ['status_pesanan' => 'diproses'])->assertSuccessful();

        // Karyawan menyelesaikan pengerjaan; status utama langsung menjadi
        // siap_diambil (tidak ada tahap pencucian/pengeringan/finishing).
        $this->patchOrderStatus($order, ['status_pesanan' => 'siap_diambil'])->assertSuccessful();

        $order->refresh();
        $this->assertSame('siap_diambil', $order->status_pesanan);
        $this->assertNull($order->completed_at);
        $this->assertNull($order->tanggal_selesai);
        $this->assertSame(['selesai'], $this->processStatuses($order));

        // Serah-terima langsung di outlet menyelesaikan pesanan.
        $this->patchOrderStatus($order, ['status_pesanan' => 'selesai'])->assertSuccessful();

        $order->refresh();
        $this->assertSame('selesai', $order->status_pesanan);
        $this->assertNotNull($order->completed_at);
        $this->assertNotNull($order->tanggal_selesai);
        $this->assertSame(['selesai'], $this->processStatuses($order));
    }

    public function test_siap_diambil_cannot_skip_completion(): void
    {
        $order = $this->createOrder();

        // Menunggu tidak boleh lompat ke selesai.
        $this->patchOrderStatus($order, ['status_pesanan' => 'selesai'])->assertStatus(422);
        $order->refresh();
        $this->assertSame('menunggu', $order->status_pesanan);
    }

    public function test_order_cannot_skip_siap_diambil(): void
    {
        $order = $this->createOrder();

        $this->patchOrderStatus($order, ['status_pesanan' => 'selesai'])->assertStatus(422);
        $this->patchOrderStatus($order, ['status_pesanan' => 'diproses'])->assertSuccessful();

        // Tidak boleh lompat dari diproses langsung ke selesai.
        $this->patchOrderStatus($order, ['status_pesanan' => 'selesai'])->assertStatus(422);

        $order->refresh();
        $this->assertSame('diproses', $order->status_pesanan);

        // Melalui siap_diambil boleh diselesaikan setelah serah-terima.
        $this->patchOrderStatus($order, ['status_pesanan' => 'siap_diambil'])->assertSuccessful();
        $this->patchOrderStatus($order, ['status_pesanan' => 'selesai'])->assertSuccessful();
        $order->refresh();
        $this->assertSame('selesai', $order->status_pesanan);
    }

    public function test_create_delivery_requires_ready_for_pickup(): void
    {
        $order = $this->createOrder();
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/delivery', [
                'alamat_tujuan' => 'Jl. Alur No. 1',
            ])
            ->assertStatus(422);

        $this->moveToSiapDiambil($order);

        $response = $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/delivery', [
                'alamat_tujuan' => 'Jl. Alur No. 1',
            ]);

        $response->assertCreated();
        $this->assertSame('pengantaran', $response->json('data.jenis_antar_jemput'));
        $this->assertSame('menunggu', $response->json('data.status_antar_jemput'));
    }

    public function test_store_delivery_rejects_ineligible_order_and_allows_retry_after_failure(): void
    {
        $order = $this->createOrder();
        $karyawan = $this->userWithRole('karyawan');

        $payload = [
            'id_pesanan' => $order->id_pesanan,
            'jenis_antar_jemput' => 'pengantaran',
            'alamat_tujuan' => 'Jl. Alur No. 1',
        ];

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/delivery-tasks', $payload)
            ->assertStatus(422);

        $this->moveToSiapDiambil($order);

        $first = $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/delivery-tasks', $payload)
            ->assertCreated();

        // Tugas aktif yang sama tidak boleh diduplikasi.
        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/delivery-tasks', $payload)
            ->assertStatus(422);

        // Setelah gagal, pengguna boleh membuat tugas pengantaran baru.
        AntarJemput::whereKey($first->json('data.id_antar_jemput'))
            ->update(['status_antar_jemput' => 'gagal']);

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/delivery-tasks', $payload)
            ->assertCreated();
    }

    public function test_delivery_completion_uses_state_machine_and_syncs_order(): void
    {
        $order = $this->createOrder();
        $this->moveToSiapDiambil($order);

        $kurir = $this->userWithRole('kurir');

        $task = AntarJemput::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_kurir' => $kurir->id,
            'jenis_antar_jemput' => 'pengantaran',
            'status_antar_jemput' => 'barang_diantar',
            'alamat_tujuan' => 'Jl. Alur No. 1',
        ]);

        $this->actingAs($kurir, 'sanctum')
            ->patchJson('/api/v1/delivery-tasks/'.$task->id_antar_jemput.'/status', [
                'status_antar_jemput' => 'selesai',
            ])
            ->assertSuccessful();

        $order->refresh();
        $task->refresh();

        $this->assertSame('selesai', $order->status_pesanan);
        $this->assertNotNull($order->completed_at);
        $this->assertNotNull($order->tanggal_selesai);
        $this->assertSame(['selesai'], $this->processStatuses($order));
        $this->assertSame('selesai', $task->status_antar_jemput);
        $this->assertNotNull($task->tanggal_selesai);

        $this->assertDatabaseHas('riwayat_status_pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_sebelumnya' => 'siap_diambil',
            'status_selanjutnya' => 'selesai',
        ]);
    }

    public function test_delivery_cannot_complete_order_before_ready_for_pickup(): void
    {
        $order = $this->createOrder();
        $this->patchOrderStatus($order, ['status_pesanan' => 'diproses'])->assertSuccessful();

        $kurir = $this->userWithRole('kurir');
        $karyawan = $this->userWithRole('karyawan');

        // Tugas pengantaran hanya sah jika pesanan siap diambil. Ini harus ditolak.
        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/delivery-tasks', [
                'id_pesanan' => $order->id_pesanan,
                'jenis_antar_jemput' => 'pengantaran',
                'alamat_tujuan' => 'Jl. Alur No. 1',
            ])
            ->assertStatus(422);

        // Selesaikan tugas yang ada tanpa melewati siap_diambil tidak boleh menutup pesanan.
        $task = AntarJemput::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_kurir' => $kurir->id,
            'jenis_antar_jemput' => 'pengantaran',
            'status_antar_jemput' => 'barang_diantar',
            'alamat_tujuan' => 'Jl. Alur No. 1',
        ]);

        $this->actingAs($kurir, 'sanctum')
            ->patchJson('/api/v1/delivery-tasks/'.$task->id_antar_jemput.'/status', [
                'status_antar_jemput' => 'selesai',
            ])
            ->assertStatus(422);

        $order->refresh();
        $task->refresh();

        $this->assertSame('diproses', $order->status_pesanan);
        $this->assertNull($order->completed_at);
        $this->assertSame('barang_diantar', $task->status_antar_jemput);
        $this->assertNull($task->tanggal_selesai);
    }

    public function test_cancelled_order_cannot_be_processed_or_delivered(): void
    {
        $order = $this->createOrder();
        $order->update(['status_pesanan' => 'dibatalkan']);

        $this->patchOrderStatus($order, ['status_pesanan' => 'diproses'])->assertStatus(422);

        $this->actingAs($this->userWithRole('karyawan'), 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/delivery', [
                'alamat_tujuan' => 'Jl. Alur No. 1',
            ])
            ->assertStatus(422);

        $order->refresh();
        $this->assertSame('dibatalkan', $order->status_pesanan);
    }

    public function test_status_and_delivery_permissions_match_role_matrix(): void
    {
        $order = $this->createOrder();

        // P0 final: Owner punya orders.update-status (boleh ubah status), tetapi
        // tidak punya delivery.assign (tidak boleh buat delivery) maupun orders.create.
        // Admin & Kurir tidak punya orders.update-status maupun delivery.assign.
        $this->actingAs($this->userWithRole('owner'), 'sanctum')
            ->patchJson('/api/v1/orders/'.$order->id_pesanan.'/status', [
                'status_pesanan' => 'diproses',
            ])
            ->assertOk();

        // Owner tidak boleh melanjutkan ke 'siap_diambil'? -> wajib: orders.update-status
        // adalah permission penuh, jadi Owner BOLEH maju. Uji penolakan hanya untuk
        // role yang benar-benar tidak punya permission tersebut.
        foreach (['admin', 'kurir'] as $role) {
            $this->actingAs($this->userWithRole($role), 'sanctum')
                ->patchJson('/api/v1/orders/'.$order->id_pesanan.'/status', [
                    'status_pesanan' => 'siap_diambil',
                ])
                ->assertForbidden();
        }

        // Owner maju ke 'siap_diambil' karena memegang orders.update-status.
        $this->actingAs($this->userWithRole('owner'), 'sanctum')
            ->patchJson('/api/v1/orders/'.$order->id_pesanan.'/status', [
                'status_pesanan' => 'siap_diambil',
            ])
            ->assertOk();

        // Delivery assignment tetap hanya untuk Karyawan (delivery.assign);
        // Owner, Admin, dan Kurir tidak punya permission tersebut.
        foreach (['owner', 'admin', 'kurir'] as $role) {
            $this->actingAs($this->userWithRole($role), 'sanctum')
                ->postJson('/api/v1/orders/'.$order->id_pesanan.'/delivery', [
                    'alamat_tujuan' => 'Jl. Alur No. 1',
                ])
                ->assertForbidden();
        }

        $this->actingAs($this->userWithRole('karyawan'), 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/delivery', [
                'alamat_tujuan' => 'Jl. Alur No. 1',
            ])
            ->assertCreated();
    }

    public function test_order_resource_returns_transition_rules_as_arrays_not_objects(): void
    {
        $order = $this->createOrder();

        $karyawan = $this->userWithRole('karyawan');
        $response = $this->actingAs($karyawan, 'sanctum')
            ->getJson('/api/v1/orders/'.$order->id_pesanan);

        $response->assertOk();
        $data = $response->json('data');

        // Klaim bug: frontend menerima object {} karena backend mengembalikan closure.
        $this->assertIsArray($data['allowed_status_transitions']);
        $this->assertIsArray($data['allowed_process_transitions']);
        $this->assertContains('diproses', $data['allowed_status_transitions']);
        // Tahapan proses tidak lagi di-ekspos sebagai transisi utama.
        $this->assertSame([], $data['allowed_process_transitions']);
    }

    public function test_order_resource_after_completion_returns_siap_diambil_as_next_main_status(): void
    {
        $order = $this->createOrder();
        $karyawan = $this->userWithRole('karyawan');

        $this->patchOrderStatus($order, ['status_pesanan' => 'diproses'])->assertSuccessful();

        $response = $this->actingAs($karyawan, 'sanctum')
            ->getJson('/api/v1/orders/'.$order->id_pesanan);

        $data = $response->json('data');
        $this->assertIsArray($data['allowed_status_transitions']);
        $this->assertContains('siap_diambil', $data['allowed_status_transitions']);
    }
}
