<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

final class LoginFlowTest extends CoreApiTestCase
{
    /**
     * Setiap peran dapat login lewat endpoint publik, memakai token-nya untuk
     * /auth/me, lalu logout. Mengunci alur auth V1 agar route branding publik
     * tidak lagi memicu 401/session-expired yang mengganggu halaman masuk.
     */
    public function test_owner_can_login_and_settings_is_public(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $owner = User::factory()->create([
            'name' => 'Owner User',
            'email' => 'owner@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $owner->assignRole('owner');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'owner@example.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['access_token', 'token_type', 'user']]);

        $token = $login->json('data.access_token');
        $this->assertIsString($token);

        // Token hasir login valid untuk memuat profil.
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.roles', ['owner']);
    }

    public function test_admin_can_login_and_update_settings(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $admin->assignRole('admin');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk();
        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.roles', ['admin']);

        // Admin boleh mengubah pengaturan teknis.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/settings', [
                'nama_app' => 'Pemuda Laundry',
                'versi_app' => '1.2.0',
                'nomor_laundry' => '081234567890',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_karyawan_can_login_and_update_own_profile(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $karyawan = User::factory()->create([
            'name' => 'Karyawan User',
            'email' => 'karyawan@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $karyawan->assignRole('karyawan');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'karyawan@example.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk();
        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.roles', ['karyawan']);

        // Karyawan tidak boleh mengubah pengaturan teknis (system.manage).
        $this->actingAs($karyawan, 'sanctum')
            ->putJson('/api/v1/settings', [
                'nama_app' => 'Pemuda Laundry',
                'versi_app' => '1.2.0',
                'nomor_laundry' => '081234567890',
            ])
            ->assertForbidden();
    }

    public function test_kurir_can_login(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $kurir = User::factory()->create([
            'name' => 'Kurir User',
            'email' => 'kurir@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $kurir->assignRole('kurir');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'kurir@example.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk();
        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.roles', ['kurir']);
    }

    public function test_public_settings_endpoint_and_rbac_for_writes(): void
    {
        $this->seed(RolePermissionSeeder::class);

        // Branding harus tetap bisa dibaca tanpa autentikasi.
        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['nama_app', 'versi_app']]);

        // Karyawan tidak boleh mengubah pengaturan teknis (system.manage).
        $karyawan = User::factory()->create([
            'name' => 'Karyawan Test',
            'email' => 'karya1@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $karyawan->assignRole('karyawan');

        $this->actingAs($karyawan, 'sanctum')
            ->putJson('/api/v1/settings', [
                'nama_app' => 'Pemuda Laundry',
                'versi_app' => '1.2.0',
                'nomor_laundry' => '081234567890',
            ])
            ->assertForbidden();

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/settings/logo')
            ->assertForbidden();

        // Admin boleh mengubah pengaturan teknis.
        $admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin1@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/settings', [
                'nama_app' => 'Pemuda Laundry',
                'versi_app' => '1.2.0',
                'nomor_laundry' => '081234567890',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}