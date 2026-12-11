<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * Regression Core V1: legacy surfaces work after BI V2 removal.
 * Includes legacy revenue semantics (jumlah_bayar).
 */
final class V1RegressionTest extends CoreApiTestCase
{
    public function test_v1_read_surfaces_still_work(): void
    {
        $this->setClock('2026-11-20 10:00:00');
        $master = $this->seedMasterData();
        $owner = $this->userWithRole('owner');
        $this->seed(RolePermissionSeeder::class);

        $order = $this->orderWithLines(
            [['harga' => 10000, 'jumlah' => 20]],
            ['status_pesanan' => 'selesai', 'tanggal_masuk' => '2026-11-02 08:00:00']
        );
        $payment = $this->successfulPayment($order, 100000, $master['cash'], 250000);

        $this->assertSame(250000.0, (float) $payment->jumlah_bayar);
        $this->assertSame(100000.0, (float) $payment->amount_applied);

        $jsonEndpoints = [
            '/api/v1/auth/me',
            '/api/v1/users',
            '/api/v1/services',
            '/api/v1/services/'.$master['layanan']->id_layanan,
            '/api/v1/service-times',
            '/api/v1/payment-methods',
            '/api/v1/payment-methods/'.$master['cash']->id_metode_pembayaran,
            '/api/v1/payments',
            '/api/v1/payments/'.$payment->id_pembayaran,
            '/api/v1/orders',
            '/api/v1/orders/'.$order->id_pesanan,
            '/api/v1/expenses',
            '/api/v1/delivery-tasks',
        ];

        foreach ($jsonEndpoints as $endpoint) {
            $response = $this->actingAs($owner, 'sanctum')->getJson($endpoint);
            $response->assertOk("Endpoint {$endpoint} harus tersedia.");

            $body = $response->json();
            $this->assertIsArray($body, "Endpoint {$endpoint} harus mengembalikan JSON.");
            $this->assertTrue(
                array_key_exists('data', $body) || array_key_exists('success', $body),
                "Endpoint {$endpoint} harus memiliki envelope data/success."
            );

            if (array_key_exists('success', $body)) {
                $this->assertTrue($body['success'], "Endpoint {$endpoint} menandakan gagal.");
            }
        }

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.metrics.revenue', 200000)
            ->assertJsonPath('data.metrics.totalOrders', 1);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/orders/'.$order->id_pesanan)
            ->assertOk()
            ->assertJsonPath('data.id_pesanan', $order->id_pesanan);

        $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/orders/'.$order->id_pesanan.'/receipt')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->assertNotNull(Layanan::find($master['layanan']->id_layanan));
        $this->assertNotNull(MetodePembayaran::find($master['cash']->id_metode_pembayaran));
        $this->assertNotNull(Pesanan::find($order->id_pesanan));
    }

    public function test_v1_admin_role_and_settings_surfaces_are_unchanged_and_v2_grants_survive(): void
    {
        $admin = $this->userWithRole('admin');
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/role-permission/karyawan')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('role', 'karyawan');

        $staff = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/user-permission/'.$staff->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue($admin->fresh()->hasPermissionTo('bi.finance.view'));
        // bi.* permissions remain in DB after BI V2 removal, but are isolated via role seeding.

        $owner = $this->userWithRole('owner');
        $this->assertTrue($owner->fresh()->hasPermissionTo('bi.finance.view'));

        $this->assertNotSame($admin->id, $owner->id);
        $this->assertInstanceOf(User::class, $admin);
    }
}
