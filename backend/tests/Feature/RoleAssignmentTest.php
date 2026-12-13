<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\CoreApiTestCase;

class RoleAssignmentTest extends CoreApiTestCase
{
    public function test_role_addition_is_persisted_in_database(): void
    {
        // Create a user with Karyawan role
        $karyawan = User::factory()->create(['name' => 'Test Karyawan', 'email' => 'karyawan@example.test']);
        $karyawan->assignRole('karyawan');
        
        $this->assertTrue($karyawan->fresh()->hasRole('karyawan'));
        
        // Add Kurir role via API
        $this->actingAs($this->userWithRole('admin'), 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();
        
        // Verify through API response
        $response = $this->actingAs($this->userWithRole('admin'), 'sanctum')
            ->getJson('/api/v1/users/'.$karyawan->id);
        
        $roles = $response->json('data.roles');
        $this->assertContains('karyawan', $roles);
        $this->assertContains('kurir', $roles);
    }
    
    public function test_role_addition_is_additive_and_persists_after_reload(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = User::factory()->create(['name' => 'Test User', 'email' => 'test@example.test']);
        $karyawan->assignRole('karyawan');
        
        // Add Kurir role
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();
            
        // Reload from database and verify both roles exist
        $karyawan->refresh();
        $roles = $karyawan->fresh()->getRoleNames()->all();
        $this->assertContains('karyawan', $roles);
        $this->assertContains('kurir', $roles);
    }
    
    public function test_multiple_role_additions_persist_independently(): void
    {
        $admin = $this->userWithRole('admin');
        // User starts with no roles
        $user = User::factory()->create(['name' => 'Multi Role User', 'email' => 'multi@example.test']);
        
        // Add Kurir first
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$user->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();
            
        // Add Owner second
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$user->id.'/roles', ['roles' => ['owner']])
            ->assertOk();
            
        $user->refresh();
        $roles = $user->fresh()->getRoleNames()->all();
        $this->assertContains('kurir', $roles);
        $this->assertContains('owner', $roles);
    }
}