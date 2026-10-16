<?php

namespace Tests\Feature;

use App\Jobs\ApplyScreenLockJob;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenLockTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_can_access_screen_lock_index(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->get('/screen-locks');
        $response->assertStatus(200);
        $response->assertSee('Kebijakan Kunci Layar Otomatis');
        $response->assertSee('Atur Waktu Auto-Lock');
        $response->assertSee('Hapus / Reset Waktu Lock');
    }

    public function test_admin_can_deploy_screen_lock_policy_set(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_lock_dev_1',
            'hostname' => 'LAP-LOCK-001',
            'ip_address' => '192.168.2.55',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/screen-locks/deploy', [
            'action' => 'set',
            'timeout_minutes' => 10,
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'screen_lock')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('screen_lock', $deployment->type);
        $this->assertEquals('set', $deployment->payload['action']);
        $this->assertEquals(10, $deployment->payload['timeout_minutes']);
        $this->assertEquals(600, $deployment->payload['inactivity_timeout_secs']);

        // Verify deployment item
        $item = $deployment->items()->first();
        $this->assertNotNull($item);
        $this->assertEquals($device->id, $item->device_id);

        // Test job execution with mock client
        $job = new ApplyScreenLockJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);

        // Verify config state
        $device->refresh();
        $state = $device->screenLockState;
        $this->assertNotNull($state);
        $this->assertEquals('in_sync', $state->sync_status);
        $this->assertEquals(10, $state->desired_config['timeout_minutes']);
    }

    public function test_admin_can_deploy_screen_lock_policy_disable(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_lock_dev_2',
            'hostname' => 'LAP-LOCK-002',
            'ip_address' => '192.168.2.56',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/screen-locks/deploy', [
            'action' => 'disable',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'screen_lock')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('screen_lock', $deployment->type);
        $this->assertEquals('disable', $deployment->payload['action']);
        $this->assertEquals(0, $deployment->payload['timeout_minutes']);

        // Test job execution with mock client
        $item = $deployment->items()->first();
        $this->assertNotNull($item);

        $job = new ApplyScreenLockJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);

        $device->refresh();
        $state = $device->screenLockState;
        $this->assertNotNull($state);
        $this->assertEquals('in_sync', $state->sync_status);
        $this->assertEquals(0, $state->desired_config['timeout_minutes']);
    }

    public function test_admin_can_deploy_screen_lock_by_room(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $r5Dev1 = Device::create([
            'mesh_device_id' => 'node//test_r5_1',
            'hostname' => 'LAP-R5-001',
            'ip_address' => '192.168.5.10',
            'connection_status' => 'online',
        ]);
        $r5Dev2 = Device::create([
            'mesh_device_id' => 'node//test_r5_2',
            'hostname' => 'LAP-R5-002',
            'ip_address' => '192.168.5.11',
            'connection_status' => 'online',
        ]);
        $r7Dev = Device::create([
            'mesh_device_id' => 'node//test_r7_1',
            'hostname' => 'LAP-R7-001',
            'ip_address' => '192.168.7.20',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/screen-locks/deploy', [
            'action' => 'set',
            'timeout_minutes' => 5,
            'target_type' => 'room',
            'target_room_number' => 5,
        ]);

        $deployment = Deployment::where('type', 'screen_lock')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));

        $targetIds = $deployment->items()->pluck('device_id')->toArray();
        $this->assertContains($r5Dev1->id, $targetIds);
        $this->assertContains($r5Dev2->id, $targetIds);
        $this->assertNotContains($r7Dev->id, $targetIds);
    }
}

