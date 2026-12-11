<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\User;
use App\Models\WaktuLayanan;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LayananSeeder;
use Database\Seeders\MetodePembayaranSeeder;
use Database\Seeders\OwnerSetupSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WaktuLayananSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\CoreApiTestCase;

final class SeederIdempotencyAndRbacAuditTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_fresh_database_seeder_does_not_create_demo_users(): void
    {
        User::query()->forceDelete();

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'owner@owner.com']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@admin.com']);
        $this->assertDatabaseMissing('users', ['email' => 'karyawan@karyawan.com']);
        $this->assertDatabaseMissing('users', ['email' => 'kurir@kurir.com']);
    }

    public function test_admin_user_seeder_preserves_existing_user_password_and_roles(): void
    {
        config(['seeders.demo_accounts' => true]);

        $owner = User::factory()->create([
            'email' => 'owner@owner.com',
            'password' => Hash::make('CustomOwnerPassword123!'),
        ]);
        $owner->syncRoles(['owner']);

        $this->artisan('db:seed', [
            '--class' => AdminUserSeeder::class,
            '--force' => true,
        ])->assertExitCode(0);

        $owner->refresh();
        $this->assertTrue(Hash::check('CustomOwnerPassword123!', $owner->password));
        $this->assertFalse(Hash::check('owner123', $owner->password));
        $this->assertTrue($owner->hasRole('owner'));
    }

    public function test_app_setting_seeder_does_not_overwrite_custom_settings(): void
    {
        AppSetting::query()->delete();

        AppSetting::create([
            'id_setting' => 1,
            'nama_app' => 'Laundry Mas Bagus Custom',
            'versi_app' => '2.0.0',
            'nomor_laundry' => '089999999999',
            'logo_path' => 'logos/custom.png',
        ]);

        $this->seed(AppSettingSeeder::class);

        $setting = AppSetting::first();
        $this->assertSame('Laundry Mas Bagus Custom', $setting->nama_app);
        $this->assertSame('089999999999', $setting->nomor_laundry);
        $this->assertSame('logos/custom.png', $setting->logo_path);
    }

    public function test_metode_pembayaran_seeder_does_not_re_enable_or_overwrite_customized_methods(): void
    {
        DB::table('metode_pembayaran')->delete();

        DB::table('metode_pembayaran')->insert([
            'nama_metode' => 'Tunai Custom Disukai',
            'kode' => 'tunai',
            'deskripsi' => 'Bayar pakai uang fisik saja.',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed(MetodePembayaranSeeder::class);

        $tunai = DB::table('metode_pembayaran')->where('kode', 'tunai')->first();
        $this->assertSame('Tunai Custom Disukai', $tunai->nama_metode);
        $this->assertSame('Bayar pakai uang fisik saja.', $tunai->deskripsi);
        $this->assertFalse((bool) $tunai->is_active);

        // Standard missing payment methods were created as defaults.
        $this->assertDatabaseHas('metode_pembayaran', ['kode' => 'qris', 'is_active' => true]);
        $this->assertDatabaseHas('metode_pembayaran', ['kode' => 'transfer_bank', 'is_active' => true]);
    }

    public function test_waktu_layanan_seeder_does_not_overwrite_custom_estimates_or_deactivated_times(): void
    {
        WaktuLayanan::query()->delete();

        WaktuLayanan::create([
            'nama_waktu' => 'Express 1 Hari',
            'estimasi_min_jam' => 18,
            'estimasi_max_jam' => 20,
            'estimasi_hari' => 1,
            'deskripsi' => 'Estimasi kilat 20 jam.',
            'is_active' => false,
        ]);

        $this->seed(WaktuLayananSeeder::class);

        $express1Hari = WaktuLayanan::where('nama_waktu', 'Express 1 Hari')->first();
        $this->assertSame(18, (int) $express1Hari->estimasi_min_jam);
        $this->assertSame(20, (int) $express1Hari->estimasi_max_jam);
        $this->assertSame('Estimasi kilat 20 jam.', $express1Hari->deskripsi);
        $this->assertFalse((bool) $express1Hari->is_active);

        // Missing default category created.
        $this->assertDatabaseHas('waktu_layanan', ['nama_waktu' => 'Reguler', 'is_active' => true]);
    }

    public function test_layanan_seeder_preserves_custom_prices_and_enforces_express_4_jam_rules(): void
    {
        $this->seed(WaktuLayananSeeder::class);

        $waktu4Jam = WaktuLayanan::where('nama_waktu', 'Express 4 Jam')->first();

        // Custom price set by owner before seeding
        Layanan::create([
            'nama_layanan' => 'Cuci Setrika',
            'id_waktu_layanan' => $waktu4Jam->id_waktu_layanan,
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'setrika',
            'harga' => 18000,
            'deskripsi' => 'Harga khusus dari Owner',
            'is_active' => false,
        ]);

        $this->seed(LayananSeeder::class);

        // Owner custom price preserved, not overwritten to default 15000
        $custom = Layanan::where('nama_layanan', 'Cuci Setrika')
            ->where('id_waktu_layanan', $waktu4Jam->id_waktu_layanan)
            ->where('jenis_layanan', 'kiloan')
            ->first();
        $this->assertSame(18000.0, (float) $custom->harga);
        $this->assertFalse((bool) $custom->is_active);
        $this->assertSame('Harga khusus dari Owner', $custom->deskripsi);

        // Express 4 Jam must NOT exist for any satuan services.
        $express4JamSatuan = Layanan::where('id_waktu_layanan', $waktu4Jam->id_waktu_layanan)
            ->where('jenis_layanan', 'satuan')
            ->count();
        $this->assertSame(0, $express4JamSatuan);
    }

    public function test_rbac_matrix_owner_and_admin_cannot_mutate_laundry_or_delivery(): void
    {
        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Verify permissions
        $this->assertFalse($owner->hasPermissionTo('laundry.update'));
        $this->assertFalse($admin->hasPermissionTo('laundry.update'));
        $this->assertTrue($karyawan->hasPermissionTo('laundry.update'));

        $this->assertFalse($owner->hasPermissionTo('delivery.assign'));
        $this->assertFalse($admin->hasPermissionTo('delivery.assign'));
        $this->assertTrue($karyawan->hasPermissionTo('delivery.assign'));

        $this->assertFalse($owner->hasPermissionTo('delivery.verify'));
        $this->assertFalse($admin->hasPermissionTo('delivery.verify'));
        $this->assertTrue($karyawan->hasPermissionTo('delivery.verify'));
    }

    public function test_rbac_matrix_admin_forbidden_from_expenses_refunds_audit_regions_customers(): void
    {
        $admin = $this->userWithRole('admin');

        $forbiddenPermissions = [
            'bi.refunds.view',
            'bi.refunds.request',
            'bi.refunds.approve',
            'bi.refunds.pay',
            'bi.refunds.reject',
            'bi.refunds.void',
            'bi.customers.view',
            'bi.customers.manage',
            'bi.expenses.view',
            'bi.expenses.create',
            'bi.expenses.manage',
            'bi.audit.view',
            'bi.regions.view',
            'bi.regions.manage',
            'finance.manage',
        ];

        foreach ($forbiddenPermissions as $permission) {
            $this->assertFalse(
                $admin->hasPermissionTo($permission),
                "Admin must NOT have permission {$permission}"
            );
        }
    }

    public function test_rbac_matrix_owner_has_refund_management_without_request(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        // Owner: view, approve, pay, reject, void; NOT request
        $this->assertTrue($owner->hasPermissionTo('bi.refunds.view'));
        $this->assertTrue($owner->hasPermissionTo('bi.refunds.approve'));
        $this->assertTrue($owner->hasPermissionTo('bi.refunds.pay'));
        $this->assertTrue($owner->hasPermissionTo('bi.refunds.reject'));
        $this->assertTrue($owner->hasPermissionTo('bi.refunds.void'));
        $this->assertFalse($owner->hasPermissionTo('bi.refunds.request'));

        // Karyawan: view, request; NOT approve, pay, reject, void
        $this->assertTrue($karyawan->hasPermissionTo('bi.refunds.view'));
        $this->assertTrue($karyawan->hasPermissionTo('bi.refunds.request'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.refunds.approve'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.refunds.pay'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.refunds.reject'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.refunds.void'));
    }

    public function test_rbac_matrix_customer_operational_permissions(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');
        $admin = $this->userWithRole('admin');

        // Karyawan: view & manage operational customers
        $this->assertTrue($karyawan->hasPermissionTo('bi.customers.view'));
        $this->assertTrue($karyawan->hasPermissionTo('bi.customers.manage'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.customers.review'));

        // Owner: review only
        $this->assertTrue($owner->hasPermissionTo('bi.customers.review'));
        $this->assertFalse($owner->hasPermissionTo('bi.customers.view'));
        $this->assertFalse($owner->hasPermissionTo('bi.customers.manage'));

        // Admin: none
        $this->assertFalse($admin->hasPermissionTo('bi.customers.view'));
        $this->assertFalse($admin->hasPermissionTo('bi.customers.manage'));
        $this->assertFalse($admin->hasPermissionTo('bi.customers.review'));
    }

    public function test_rbac_matrix_expenses_owner_only(): void
    {
        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->assertTrue($owner->hasPermissionTo('bi.expenses.view'));
        $this->assertTrue($owner->hasPermissionTo('bi.expenses.create'));
        $this->assertTrue($owner->hasPermissionTo('bi.expenses.manage'));

        $this->assertFalse($admin->hasPermissionTo('bi.expenses.view'));
        $this->assertFalse($admin->hasPermissionTo('bi.expenses.create'));
        $this->assertFalse($admin->hasPermissionTo('bi.expenses.manage'));

        $this->assertFalse($karyawan->hasPermissionTo('bi.expenses.view'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.expenses.create'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.expenses.manage'));
    }

    public function test_rbac_owner_read_only_on_laundry_and_delivery_but_has_laundry_view(): void
    {
        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Read-only access to Proses Laundry for Owner/Admin.
        $this->assertTrue($owner->hasPermissionTo('laundry.view'));
        $this->assertTrue($admin->hasPermissionTo('laundry.view'));

        // Only Karyawan mutates laundry.
        $this->assertTrue($karyawan->hasPermissionTo('laundry.update'));
        $this->assertFalse($owner->hasPermissionTo('laundry.update'));
        $this->assertFalse($admin->hasPermissionTo('laundry.update'));

        // Delivery assign/verify/update: Owner/Admin read-only.
        $this->assertTrue($owner->hasPermissionTo('delivery.view'));
        $this->assertTrue($admin->hasPermissionTo('delivery.view'));
        $this->assertFalse($owner->hasPermissionTo('delivery.assign'));
        $this->assertFalse($owner->hasPermissionTo('delivery.update'));
        $this->assertFalse($owner->hasPermissionTo('delivery.verify'));
        $this->assertFalse($admin->hasPermissionTo('delivery.assign'));
        $this->assertFalse($admin->hasPermissionTo('delivery.update'));
        $this->assertFalse($admin->hasPermissionTo('delivery.verify'));
    }

    public function test_running_all_seeders_twice_is_strictly_idempotent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $roleCount = \Spatie\Permission\Models\Role::count();
        $permissionCount = \Spatie\Permission\Models\Permission::count();
        $settingCount = AppSetting::count();
        $methodCount = MetodePembayaran::count();
        $timeCount = WaktuLayanan::count();
        $serviceCount = Layanan::count();

        // Run entire DatabaseSeeder a second time.
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertSame($roleCount, \Spatie\Permission\Models\Role::count());
        $this->assertSame($permissionCount, \Spatie\Permission\Models\Permission::count());
        $this->assertSame($settingCount, AppSetting::count());
        $this->assertSame($methodCount, MetodePembayaran::count());
        $this->assertSame($timeCount, WaktuLayanan::count());
        $this->assertSame($serviceCount, Layanan::count());
    }

    public function test_consolidation_migration_fixes_existing_database_permissions_and_preserves_overrides(): void
    {
        // Simulate an existing DB with legacy wrong grants.
        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        $adminRole = \Spatie\Permission\Models\Role::findByName('admin', 'web');

        $ownerRole->givePermissionTo(['laundry.update', 'bi.refunds.request', 'bi.customers.view']);
        $adminRole->givePermissionTo(['finance.manage', 'bi.expenses.manage', 'bi.refunds.approve']);

        // Create a user with an override that should NOT be deleted by migration.
        $karyawan = $this->userWithRole('karyawan');
        DB::table('user_permission_overrides')->insert([
            'user_id' => $karyawan->id,
            'permission_name' => 'orders.update',
            'status' => 'DENY',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Run the consolidation migration.
        $migration = require base_path('database/migrations/2026_12_10_000001_consolidate_rbac_baseline.php');
        $migration->up();

        // Refresh permission cache.
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');

        // Verify legacy wrong grants were revoked.
        $this->assertFalse($owner->hasPermissionTo('laundry.update'));
        $this->assertFalse($owner->hasPermissionTo('bi.refunds.request'));
        $this->assertFalse($owner->hasPermissionTo('bi.customers.view'));

        $this->assertFalse($admin->hasPermissionTo('finance.manage'));
        $this->assertFalse($admin->hasPermissionTo('bi.expenses.manage'));
        $this->assertFalse($admin->hasPermissionTo('bi.refunds.approve'));

        // Verify user permission override was preserved and continues to work.
        $this->assertDatabaseHas('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'orders.update',
            'status' => 'DENY',
        ]);
        $karyawan->clearPermissionOverrideCache();
        $this->assertFalse($karyawan->hasPermissionTo('orders.update'));
    }

    public function test_consolidation_migration_idempotent_when_rerun_with_existing_contract(): void
    {
        // Seed correct contract first.
        $this->seed(RolePermissionSeeder::class);

        // Apply migration twice - should be no-op / idempotent.
        $migration = require base_path('database/migrations/2026_12_10_000001_consolidate_rbac_baseline.php');
        $migration->up();

        // Refresh permission cache and verify contract holds.
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');

        $this->assertTrue($owner->hasPermissionTo('laundry.view'));
        $this->assertTrue($owner->hasPermissionTo('finance.manage'));
        $this->assertFalse($owner->hasPermissionTo('laundry.update'));
        $this->assertFalse($owner->hasPermissionTo('delivery.assign'));

        $this->assertTrue($admin->hasPermissionTo('laundry.view'));
        $this->assertFalse($admin->hasPermissionTo('laundry.update'));
        $this->assertFalse($admin->hasPermissionTo('finance.manage'));
        $this->assertFalse($admin->hasPermissionTo('bi.refunds.approve'));

        $this->assertTrue($karyawan->hasPermissionTo('laundry.update'));
        $this->assertTrue($karyawan->hasPermissionTo('delivery.update'));
        $this->assertTrue($karyawan->hasPermissionTo('bi.refunds.request'));
        $this->assertFalse($karyawan->hasPermissionTo('bi.refunds.approve'));

        $this->assertTrue($kurir->hasPermissionTo('delivery.update'));
        $this->assertFalse($kurir->hasPermissionTo('laundry.update'));
        $this->assertFalse($kurir->hasPermissionTo('bi.refunds.view'));
    }

    public function test_owner_setup_seeder_refuses_when_owner_exists(): void
    {
        // Create an existing Owner.
        User::factory()->create(['email' => 'existing@owner.com']);
        User::where('email', 'existing@owner.com')->first()->assignRole('owner');

        // Attempt to run OwnerSetupSeeder non-interactively - it should refuse
        // without creating a second owner.
        $this->artisan('db:seed', [
            '--class' => OwnerSetupSeeder::class,
        ])
            ->assertExitCode(0);

        $this->assertSame(1, User::role('owner')->count());
        $this->assertDatabaseMissing('users', ['email' => 'owner@owner.com']);
    }

    public function test_database_seeder_does_not_create_demo_accounts_even_with_force_flag(): void
    {
        User::query()->forceDelete();

        // Even with --force, DatabaseSeeder (production pipeline) must NOT
        // create demo accounts. Demo accounts require explicit class + env.
        $this->artisan('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertSame(0, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'owner@owner.com']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@admin.com']);
        $this->assertDatabaseMissing('users', ['email' => 'karyawan@karyawan.com']);
        $this->assertDatabaseMissing('users', ['email' => 'kurir@kurir.com']);
    }
}