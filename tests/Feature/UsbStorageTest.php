<?php

namespace Tests\Feature;

use App\Jobs\ApplyUsbStorageJob;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsbStorageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_can_access_usb_storage_index(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin)->get('/usb-storage');
        $response->assertStatus(200);
        $response->assertSee('Proteksi Port USB Flashdisk & External Storage', false);
        $response->assertSee('Blokir USB Flashdisk');
        $response->assertSee('Kembalikan Normal');
    }

    public function test_admin_can_deploy_usb_storage_policy_block(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_usb_dev_1',
            'hostname' => 'LAP-SEC-USB-01',
            'ip_address' => '192.168.2.55',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/usb-storage/deploy', [
            'action' => 'block',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'usb_storage')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('usb_storage', $deployment->type);
        $this->assertEquals('block', $deployment->payload['action']);

        // Verify deployment item
        $item = $deployment->items()->first();
        $this->assertNotNull($item);
        $this->assertEquals($device->id, $item->device_id);

        // Test job execution with mock client
        $job = new ApplyUsbStorageJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);

        // Verify config state
        $device->refresh();
        $state = $device->usbStorageState;
        $this->assertNotNull($state);
        $this->assertEquals('in_sync', $state->sync_status);
        $this->assertEquals('block', $state->desired_config['action']);
        $this->assertEquals(4, $state->reported_config['usbstor_start']);
        $this->assertEquals('blocked', $state->reported_config['status']);
    }

    public function test_admin_can_deploy_usb_storage_policy_unblock(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_usb_dev_2',
            'hostname' => 'LAP-SEC-USB-02',
            'ip_address' => '192.168.2.56',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/usb-storage/deploy', [
            'action' => 'unblock',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'usb_storage')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('usb_storage', $deployment->type);
        $this->assertEquals('unblock', $deployment->payload['action']);

        // Verify deployment item
        $item = $deployment->items()->first();
        $this->assertNotNull($item);
        $this->assertEquals($device->id, $item->device_id);

        // Test job execution with mock client
        $job = new ApplyUsbStorageJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertEquals('succeeded', $item->status, (string)$item->last_error_message);

        // Verify config state
        $device->refresh();
        $state = $device->usbStorageState;
        $this->assertNotNull($state);
        $this->assertEquals('in_sync', $state->sync_status);
        $this->assertEquals('unblock', $state->desired_config['action']);
        $this->assertEquals(3, $state->reported_config['usbstor_start']);
        $this->assertEquals('unblocked', $state->reported_config['status']);
    }

    public function test_admin_can_deploy_usb_storage_by_room(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $deviceRoom3 = Device::create([
            'mesh_device_id' => 'node//test_usb_room3',
            'hostname' => 'LAP-R3-01',
            'ip_address' => '192.168.3.10',
            'connection_status' => 'online',
        ]);

        $deviceRoom4 = Device::create([
            'mesh_device_id' => 'node//test_usb_room4',
            'hostname' => 'LAP-R4-01',
            'ip_address' => '192.168.4.10',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/usb-storage/deploy', [
            'action' => 'block',
            'target_type' => 'room',
            'target_room_number' => '3',
        ]);

        $deployment = Deployment::where('type', 'usb_storage')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));

        $itemDeviceIds = $deployment->items()->pluck('device_id')->toArray();
        $this->assertContains($deviceRoom3->id, $itemDeviceIds);
        $this->assertNotContains($deviceRoom4->id, $itemDeviceIds);
    }

    public function test_usb_storage_deployment_validation(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        // Invalid action
        $response = $this->actingAs($admin)->post('/usb-storage/deploy', [
            'action' => 'invalid_action',
            'target_type' => 'all',
        ]);
        $response->assertSessionHasErrors(['action']);

        // Missing target devices when target_type is devices
        $response = $this->actingAs($admin)->post('/usb-storage/deploy', [
            'action' => 'block',
            'target_type' => 'devices',
            'target_device_ids' => [],
        ]);
        $response->assertSessionHasErrors(['target_device_ids']);
    }

    public function test_device_detail_displays_usb_storage_state(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $device = Device::create([
            'mesh_device_id' => 'node//test_dev_detail_usb',
            'hostname' => 'LAP-DETAIL-01',
            'ip_address' => '192.168.2.99',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->get(route('devices.show', $device->id));
        $response->assertStatus(200);
        $response->assertSee('Proteksi USB Storage');
    }
}

