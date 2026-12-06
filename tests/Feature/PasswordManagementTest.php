<?php

namespace Tests\Feature;

use App\Jobs\UpdatePasswordJob;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_can_access_password_management_index(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->get('/passwords');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Sandi Akun Laptop');
        $response->assertSee('Akun User');
        $response->assertSee('Administrator');
    }

    public function test_admin_can_deploy_password_to_specific_device(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_dev_1',
            'hostname' => 'LAP-PWD-001',
            'ip_address' => '192.168.2.77',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'account_type' => 'user',
            'password' => 'P@ssword1234!',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
            'user_cannot_change_password' => 1,
            'password_never_expires' => 1,
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('password', $deployment->type);
        $this->assertEquals('devices', $deployment->target_type);
        $this->assertNotNull($deployment->payload);
        $this->assertEquals('User', $deployment->payload['username']);
        $this->assertTrue($deployment->payload['user_cannot_change_password']);
        $this->assertTrue($deployment->payload['password_never_expires']);

        // Verify encrypted password
        $decrypted = Crypt::decryptString($deployment->payload['password_encrypted']);
        $this->assertEquals('P@ssword1234!', $decrypted);

        // Verify deployment item
        $item = $deployment->items()->first();
        $this->assertNotNull($item);
        $this->assertEquals($device->id, $item->device_id);

        // Test job execution with mock client
        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status);
        $this->assertGreaterThan(0, $item->attempts()->count());
    }

    public function test_admin_can_deploy_password_by_room(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $r2Dev1 = Device::create([
            'mesh_device_id' => 'node//test_room2_pw1',
            'hostname' => 'LAP-R2-PW1',
            'ip_address' => '192.168.2.101',
            'connection_status' => 'online',
        ]);
        $r2Dev2 = Device::create([
            'mesh_device_id' => 'node//test_room2_pw2',
            'hostname' => 'LAP-R2-PW2',
            'ip_address' => '192.168.2.102',
            'connection_status' => 'online',
        ]);
        $r13Dev = Device::create([
            'mesh_device_id' => 'node//test_room13_pw1',
            'hostname' => 'LAP-R13-PW1',
            'ip_address' => '192.168.13.101',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'account_type' => 'administrator',
            'password' => 'AdminStrong2026#',
            'target_type' => 'room',
            'target_room_number' => 2,
            'user_cannot_change_password' => 0,
            'password_never_expires' => 1,
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));

        $targetIds = $deployment->items()->pluck('device_id')->toArray();
        $this->assertContains($r2Dev1->id, $targetIds);
        $this->assertContains($r2Dev2->id, $targetIds);
        $this->assertNotContains($r13Dev->id, $targetIds);
    }

    public function test_password_validation_requires_minimum_length(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        // 7 chars with 4 categories -> still fails min length 8
        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'user',
            'password' => 'Aa1@xyz', // 7 chars
            'target_type' => 'all',
        ]);

        $response->assertSessionHasErrors(['password']);
    }

    public function test_password_validation_requires_minimum_3_of_4_character_categories(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        // Only lowercase + numbers (2 categories) -> fails for custom set
        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'user',
            'password' => 'mptb1234', // length 8, but only 2 categories
            'target_type' => 'all',
        ]);

        $response->assertSessionHasErrors(['password']);

        // Only lowercase (1 category) -> fails
        $response2 = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'user',
            'password' => 'onlylowercasepw',
            'target_type' => 'all',
        ]);

        $response2->assertSessionHasErrors(['password']);
    }

    public function test_password_validation_accepts_valid_complex_passwords(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_complex_dev',
            'hostname' => 'LAP-PWD-COMPLEX',
            'ip_address' => '192.168.2.99',
            'connection_status' => 'online',
        ]);

        // 3 of 4 categories: lowercase + uppercase + number (8 chars)
        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'user',
            'password' => 'Mptb1234',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('deployments', [
            'type' => 'password',
        ]);
    }

    public function test_admin_can_deploy_reset_default_password(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_reset_dev',
            'hostname' => 'LAP-PWD-RESET',
            'ip_address' => '192.168.2.88',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'reset_default',
            'account_type' => 'user',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('reset_default', $deployment->payload['action_type']);
        $this->assertEquals('User', $deployment->payload['username']);
        $this->assertTrue($deployment->payload['must_change_at_logon']);
        $this->assertFalse($deployment->payload['user_cannot_change_password']);
        $this->assertFalse($deployment->payload['password_never_expires']);
        $this->assertEquals(30, $deployment->payload['max_password_age_days']);

        // Password should be default mptb1234
        $decrypted = Crypt::decryptString($deployment->payload['password_encrypted']);
        $this->assertEquals('mptb1234', $decrypted);

        // Test job execution with mock client
        $item = $deployment->items()->first();
        $this->assertNotNull($item);

        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);
    }

    public function test_password_expiration_policy_enforces_30_days_for_user_and_exempts_administrator(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_expiry_dev',
            'hostname' => 'LAP-PWD-EXPIRY',
            'ip_address' => '192.168.2.95',
            'connection_status' => 'online',
        ]);

        // 1. Regular user: password_never_expires defaults to false, max_password_age_days is 30
        $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'user',
            'password' => 'UserSecure2026#',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $userDeployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($userDeployment);
        $this->assertEquals('User', $userDeployment->payload['username']);
        $this->assertFalse($userDeployment->payload['password_never_expires']);
        $this->assertEquals(30, $userDeployment->payload['max_password_age_days']);

        // 2. Administrator: password_never_expires is ALWAYS true (never expires), even if requested as false
        $res2 = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'administrator',
            'password' => 'AdminSecure2026#',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
            'password_never_expires' => 0,
        ]);
        $res2->assertSessionHasNoErrors();

        $adminDeployment = Deployment::where('type', 'password')->latest('id')->first();
        $this->assertNotNull($adminDeployment);
        $this->assertEquals('Administrator', $adminDeployment->payload['username']);
        $this->assertTrue($adminDeployment->payload['password_never_expires']);
        $this->assertEquals(0, $adminDeployment->payload['max_password_age_days']);

        // Verify UpdatePasswordJob runs successfully with these parameters
        $item = $adminDeployment->items()->first();
        $this->assertNotNull($item);
        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));
        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);
    }

    public function test_admin_can_deploy_clear_password(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_clear_dev',
            'hostname' => 'LAP-PWD-CLEAR',
            'ip_address' => '192.168.2.89',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'clear',
            'account_type' => 'user',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('clear', $deployment->payload['action_type']);
        $this->assertEquals('User', $deployment->payload['username']);
        $this->assertEquals('', $deployment->payload['password_encrypted']);

        // Test job execution with mock client
        $item = $deployment->items()->first();
        $this->assertNotNull($item);

        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);
    }

    public function test_admin_can_deploy_password_with_optional_old_password_for_dpapi_preservation(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_oldpass_dev',
            'hostname' => 'LAP-PWD-DPAPI',
            'ip_address' => '192.168.2.92',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'set',
            'account_type' => 'user',
            'password' => 'NewP@ssw0rd2026',
            'old_password' => 'OldP@ssw0rd2025',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertNotNull($deployment->payload['old_password_encrypted']);
        $decryptedOld = Crypt::decryptString($deployment->payload['old_password_encrypted']);
        $this->assertEquals('OldP@ssw0rd2025', $decryptedOld);

        $item = $deployment->items()->first();
        $this->assertNotNull($item);

        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);
    }

    public function test_admin_can_deploy_update_policy_without_changing_password(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_update_pol_dev',
            'hostname' => 'LAP-PWD-POLICY',
            'ip_address' => '192.168.2.93',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'update_policy',
            'account_type' => 'user',
            'max_password_age_days' => 60,
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('update_policy', $deployment->payload['action_type']);
        $this->assertEquals('User', $deployment->payload['username']);
        $this->assertNull($deployment->payload['password_encrypted']);
        $this->assertEquals(60, $deployment->payload['max_password_age_days']);
        $this->assertFalse($deployment->payload['password_never_expires']);

        $item = $deployment->items()->first();
        $this->assertNotNull($item);

        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);
    }

    public function test_admin_can_deploy_unlock_account(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_pwd_unlock_dev',
            'hostname' => 'LAP-PWD-UNLOCK',
            'ip_address' => '192.168.2.98',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/passwords/deploy', [
            'action_type' => 'unlock',
            'account_type' => 'user',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'password')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('unlock', $deployment->payload['action_type']);
        $this->assertEquals('User', $deployment->payload['username']);
        $this->assertNull($deployment->payload['password_encrypted']);

        $item = $deployment->items()->first();
        $this->assertNotNull($item);

        $job = new UpdatePasswordJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);
    }
}

