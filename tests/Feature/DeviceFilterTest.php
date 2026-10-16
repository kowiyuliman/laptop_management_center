<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceFilterTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_can_filter_devices_by_room(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        // Create test devices in Room 2 and Room 13
        Device::create([
            'mesh_device_id' => 'node//test_room_2',
            'hostname' => 'LAP-TEST-ROOM2',
            'ip_address' => '192.168.2.50',
            'connection_status' => 'online',
        ]);

        Device::create([
            'mesh_device_id' => 'node//test_room_13',
            'hostname' => 'LAP-TEST-ROOM13',
            'ip_address' => '192.168.13.99',
            'connection_status' => 'online',
        ]);

        // Filter Room 2
        $response = $this->actingAs($admin)->get('/devices?room=2');
        $response->assertStatus(200);
        $response->assertSee('LAP-TEST-ROOM2');
        $response->assertDontSee('LAP-TEST-ROOM13');

        // Filter Room 13
        $response13 = $this->actingAs($admin)->get('/devices?room=13');
        $response13->assertStatus(200);
        $response13->assertSee('LAP-TEST-ROOM13');
        $response13->assertDontSee('LAP-TEST-ROOM2');
    }

    public function test_can_filter_devices_by_ip_and_mac(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        Device::create([
            'mesh_device_id' => 'node//test_ip_mac',
            'hostname' => 'LAP-SPECIFIC-IP',
            'ip_address' => '192.168.2.188',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'connection_status' => 'online',
        ]);

        // Filter by IP
        $responseIp = $this->actingAs($admin)->get('/devices?ip=192.168.2.188');
        $responseIp->assertStatus(200);
        $responseIp->assertSee('LAP-SPECIFIC-IP');

        // Filter by MAC
        $responseMac = $this->actingAs($admin)->get('/devices?mac=AA:BB:CC');
        $responseMac->assertStatus(200);
        $responseMac->assertSee('LAP-SPECIFIC-IP');
    }

    public function test_can_deploy_wallpaper_by_room(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $wallpaper = \App\Models\Wallpaper::first();

        Device::create([
            'mesh_device_id' => 'node//test_wp_room_2_1',
            'hostname' => 'LAP-WP-R2-1',
            'ip_address' => '192.168.2.11',
            'connection_status' => 'online',
        ]);
        Device::create([
            'mesh_device_id' => 'node//test_wp_room_2_2',
            'hostname' => 'LAP-WP-R2-2',
            'ip_address' => '192.168.2.12',
            'connection_status' => 'online',
        ]);
        Device::create([
            'mesh_device_id' => 'node//test_wp_room_5',
            'hostname' => 'LAP-WP-R5-1',
            'ip_address' => '192.168.5.11',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/wallpapers/deploy', [
            'wallpaper_id' => $wallpaper->id,
            'target_type' => 'room',
            'target_room_number' => 2,
        ]);

        $deployment = \App\Models\Deployment::latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');
        $this->assertEquals('wallpaper', $deployment->type);

        $deployedDeviceIds = $deployment->items()->pluck('device_id')->toArray();
        $r2Dev1 = Device::where('hostname', 'LAP-WP-R2-1')->value('id');
        $r2Dev2 = Device::where('hostname', 'LAP-WP-R2-2')->value('id');
        $r5Dev = Device::where('hostname', 'LAP-WP-R5-1')->value('id');

        $this->assertContains($r2Dev1, $deployedDeviceIds);
        $this->assertContains($r2Dev2, $deployedDeviceIds);
        $this->assertNotContains($r5Dev, $deployedDeviceIds);
    }

    public function test_can_deploy_power_profile_by_room(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $profile = \App\Models\PowerProfile::first();

        Device::create([
            'mesh_device_id' => 'node//test_pwr_room_13_1',
            'hostname' => 'LAP-PWR-R13-1',
            'ip_address' => '192.168.13.20',
            'connection_status' => 'online',
        ]);
        Device::create([
            'mesh_device_id' => 'node//test_pwr_room_13_2',
            'hostname' => 'LAP-PWR-R13-2',
            'ip_address' => '192.168.13.21',
            'connection_status' => 'online',
        ]);
        Device::create([
            'mesh_device_id' => 'node//test_pwr_room_3',
            'hostname' => 'LAP-PWR-R3-1',
            'ip_address' => '192.168.3.10',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($admin)->post('/power-profiles/deploy', [
            'power_profile_id' => $profile->id,
            'target_type' => 'room',
            'target_room_number' => 13,
        ]);

        $deployment = \App\Models\Deployment::latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');
        $this->assertEquals('power_profile', $deployment->type);

        $deployedDeviceIds = $deployment->items()->pluck('device_id')->toArray();
        $r13Dev1 = Device::where('hostname', 'LAP-PWR-R13-1')->value('id');
        $r13Dev2 = Device::where('hostname', 'LAP-PWR-R13-2')->value('id');
        $r3Dev = Device::where('hostname', 'LAP-PWR-R3-1')->value('id');

        $this->assertContains($r13Dev1, $deployedDeviceIds);
        $this->assertContains($r13Dev2, $deployedDeviceIds);
        $this->assertNotContains($r3Dev, $deployedDeviceIds);
    }
}

