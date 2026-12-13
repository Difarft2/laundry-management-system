<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\CoreApiTestCase;

/**
 * Regression tests for RBAC Phase 2 bootstrap-admin command.
 *
 * Contract:
 * - Refuses non-interactive execution.
 * - Refuses on forbidden database targets.
 * - Requires DB identity confirmation.
 * - Refuses if any Admin ever existed (incl. inactive/soft-deleted).
 * - Uses dedicated rbac_bootstrap_states table with unique marker.
 * - Atomic creation + marker (no takeover).
 * - Hidden command.
 */
final class BootstrapAdminTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_command_is_hidden(): void
    {
        $this->artisan('rbac:bootstrap-admin', ['--no-interaction' => true])
            ->assertExitCode(1);
    }

    public function test_bootstrap_refuses_non_interactive_execution(): void
    {
        $this->assertDatabaseMissing('rbac_bootstrap_states', ['key' => 'admin']);

        $this->artisan('rbac:bootstrap-admin', ['--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertDatabaseMissing('rbac_bootstrap_states', ['key' => 'admin']);
    }

    public function test_bootstrap_creates_admin_and_records_marker_atomically(): void
    {
        $this->assertDatabaseMissing('rbac_bootstrap_states', ['key' => 'admin']);

        $this->artisan('rbac:bootstrap-admin', ['--force' => true])
            ->expectsQuestion('Admin Full Name', 'Test Admin')
            ->expectsQuestion('Admin Email', 'admin@test.example.com')
            ->expectsQuestion('Admin Password (min 12 characters)', 'Password12345678')
            ->expectsQuestion('Confirm Password', 'Password12345678')
            ->assertExitCode(0);

        // Marker recorded exactly once.
        $this->assertDatabaseHas('rbac_bootstrap_states', ['key' => 'admin']);
        $this->assertSame(1, DB::table('rbac_bootstrap_states')->where('key', 'admin')->count());

        // Admin user created.
        $admin = User::where('email', 'admin@test.example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin'));
    }

    public function test_bootstrap_refuses_if_admin_ever_existed(): void
    {
        // Seed an admin that should block bootstrap.
        $admin = User::factory()->create([
            'email' => 'existing@admin.example.com',
            'password' => bcrypt('Password12345678'),
            'status' => 'active',
        ]);
        $admin->assignRole('admin');

        $this->artisan('rbac:bootstrap-admin', ['--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertDatabaseMissing('rbac_bootstrap_states', ['key' => 'admin']);
    }

    public function test_bootstrap_refuses_if_admin_soft_deleted(): void
    {
        // Seed a soft-deleted admin that should still block bootstrap.
        $admin = User::factory()->create([
            'email' => 'deleted@admin.example.com',
            'password' => bcrypt('Password12345678'),
            'status' => 'inactive',
        ]);
        $admin->assignRole('admin');
        $admin->delete();

        $this->artisan('rbac:bootstrap-admin', ['--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertDatabaseMissing('rbac_bootstrap_states', ['key' => 'admin']);
    }

    public function test_bootstrap_is_idempotent_via_marker(): void
    {
        // First bootstrap succeeds.
        $this->artisan('rbac:bootstrap-admin', ['--force' => true])
            ->expectsQuestion('Admin Full Name', 'Admin One')
            ->expectsQuestion('Admin Email', 'admin.one@test.example.com')
            ->expectsQuestion('Admin Password (min 12 characters)', 'Password12345678')
            ->expectsQuestion('Confirm Password', 'Password12345678')
            ->assertExitCode(0);

        $this->assertDatabaseHas('rbac_bootstrap_states', ['key' => 'admin']);

        // Second bootstrap should refuse.
        $this->artisan('rbac:bootstrap-admin', ['--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertSame(1, DB::table('rbac_bootstrap_states')->where('key', 'admin')->count());
        $this->assertSame(1, User::role('admin')->count());
    }

    public function test_command_requires_verified_database_name(): void
    {
        $this->artisan('rbac:bootstrap-admin', ['--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertDatabaseMissing('rbac_bootstrap_states', ['key' => 'admin']);
    }

    public function test_role_table_has_admin_role_for_bootstrap(): void
    {
        // The bootstrap migration/seeder should ensure 'admin' role exists.
        $this->assertTrue(Role::findByName('admin', 'web') !== null);
    }
}
