<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_guest_cannot_access_user_management(): void
    {
        $response = $this->get('/users');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_access_user_management_index(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->get('/users');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Users/Index')
            ->has('users')
            ->has('stats')
            ->has('roles')
        );
    }

    public function test_admin_can_search_and_filter_users(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        User::factory()->create([
            'name' => 'Charlie Operation',
            'email' => 'charlie.op@lmc.local',
            'role' => 'it_admin',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'David Audit',
            'email' => 'david.audit@lmc.local',
            'role' => 'auditor',
            'is_active' => false,
        ]);

        // Search test
        $response = $this->actingAs($admin)->get('/users?search=Charlie');
        $response->assertStatus(200);

        // Role filter test
        $responseRole = $this->actingAs($admin)->get('/users?role=auditor');
        $responseRole->assertStatus(200);

        // Status filter test
        $responseStatus = $this->actingAs($admin)->get('/users?status=inactive');
        $responseStatus->assertStatus(200);
    }

    public function test_admin_can_create_new_user(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Eko Prasetyo',
            'email' => 'eko.prasetyo@lmc.local',
            'password' => 'SecurePass123!',
            'role' => 'it_admin',
            'is_active' => 1,
        ]);

        $response->assertRedirect('/users');
        $response->assertSessionHas('success');

        $user = User::where('email', 'eko.prasetyo@lmc.local')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Eko Prasetyo', $user->name);
        $this->assertEquals('it_admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'entity_type' => 'User',
            'entity_id' => $user->id,
        ]);
    }

    public function test_create_user_validation_fails_for_duplicate_email_or_short_password(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        // 1. Short password (< 8 chars)
        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Testing Short',
            'email' => 'short@lmc.local',
            'password' => '12345',
            'role' => 'it_admin',
        ]);
        $response->assertSessionHasErrors(['password']);

        // 2. Duplicate email
        $response2 = $this->actingAs($admin)->post('/users', [
            'name' => 'Duplicate Email',
            'email' => $admin->email,
            'password' => 'ValidPassword123!',
            'role' => 'it_admin',
        ]);
        $response2->assertSessionHasErrors(['email']);
    }

    public function test_admin_can_update_user_details_and_password(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $targetUser = User::factory()->create([
            'name' => 'Faisal Ahmad',
            'email' => 'faisal@lmc.local',
            'role' => 'it_admin',
            'is_active' => true,
            'password' => Hash::make('OldPassword123!'),
        ]);

        $response = $this->actingAs($admin)->put("/users/{$targetUser->id}", [
            'name' => 'Faisal Ahmad Updated',
            'email' => 'faisal.updated@lmc.local',
            'role' => 'auditor',
            'is_active' => 1,
            'password' => 'NewPassword2026!',
        ]);

        $response->assertRedirect('/users');
        $response->assertSessionHas('success');

        $targetUser->refresh();
        $this->assertEquals('Faisal Ahmad Updated', $targetUser->name);
        $this->assertEquals('faisal.updated@lmc.local', $targetUser->email);
        $this->assertEquals('auditor', $targetUser->role);
        $this->assertTrue(Hash::check('NewPassword2026!', $targetUser->password));

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.updated',
            'entity_type' => 'User',
            'entity_id' => $targetUser->id,
        ]);
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $targetUser = User::factory()->create([
            'name' => 'Gilang Pratama',
            'email' => 'gilang@lmc.local',
            'role' => 'it_admin',
            'is_active' => true,
            'password' => Hash::make('KeepThisSame123!'),
        ]);

        $response = $this->actingAs($admin)->put("/users/{$targetUser->id}", [
            'name' => 'Gilang Pratama Edit',
            'email' => 'gilang@lmc.local',
            'role' => 'it_admin',
            'is_active' => 1,
            'password' => '', // blank password should leave existing password untouched
        ]);

        $response->assertRedirect('/users');
        $response->assertSessionHas('success');

        $targetUser->refresh();
        $this->assertEquals('Gilang Pratama Edit', $targetUser->name);
        $this->assertTrue(Hash::check('KeepThisSame123!', $targetUser->password));
    }

    public function test_user_cannot_deactivate_themselves(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'super_admin',
            'is_active' => 0,
        ]);

        $response->assertSessionHas('error');
        $admin->refresh();
        $this->assertTrue($admin->is_active);
    }

    public function test_cannot_demote_the_last_active_super_admin(): void
    {
        // Ensure only one super_admin exists
        User::where('role', 'super_admin')->delete();

        $loneAdmin = User::factory()->create([
            'name' => 'Only Super Admin',
            'email' => 'onlysuper@lmc.local',
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($loneAdmin)->put("/users/{$loneAdmin->id}", [
            'name' => 'Only Super Admin',
            'email' => 'onlysuper@lmc.local',
            'role' => 'it_admin', // try demoting
            'is_active' => 1,
        ]);

        $response->assertSessionHas('error');
        $loneAdmin->refresh();
        $this->assertEquals('super_admin', $loneAdmin->role);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $targetUser = User::factory()->create([
            'name' => 'To Be Deleted',
            'email' => 'tobedeleted@lmc.local',
            'role' => 'it_admin',
        ]);

        $response = $this->actingAs($admin)->delete("/users/{$targetUser->id}");

        $response->assertRedirect('/users');
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deleted',
            'entity_type' => 'User',
            'entity_id' => $targetUser->id,
        ]);
    }

    public function test_user_cannot_delete_themselves(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->delete("/users/{$admin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_the_last_super_admin(): void
    {
        // Remove all other super admins except one
        User::where('role', 'super_admin')->delete();

        $loneAdmin = User::factory()->create([
            'name' => 'Lone Super Admin',
            'email' => 'lone@lmc.local',
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $itAdmin = User::factory()->create([
            'name' => 'Other IT Admin',
            'email' => 'otherit@lmc.local',
            'role' => 'it_admin',
            'is_active' => true,
        ]);

        // Acting as another user trying to delete the only super admin
        $response = $this->actingAs($itAdmin)->delete("/users/{$loneAdmin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $loneAdmin->id]);
    }
}
