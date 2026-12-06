<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsbStorageGroupDeployTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_can_deploy_usb_storage_by_group(): void
    {
        $admin = User::where('role', 'super_admin')->first()
            ?: User::factory()->create(['role' => 'super_admin']);

        $group = DeviceGroup::create([
            'name' => 'Testing IT Group',
            'mesh_group_id' => 'mesh//test_it_group_999',
        ]);

        $dev1 = Device::create([
            'mesh_device_id' => 'node//test_grp_dev_1',
            'hostname' => 'LAP-GRP-01',
            'ip_address' => '192.168.20.11',
            'connection_status' => 'online',
        ]);

        $dev2 = Device::create([
            'mesh_device_id' => 'node//test_grp_dev_2',
            'hostname' => 'LAP-GRP-02',
            'ip_address' => '192.168.20.12',
            'connection_status' => 'online',
        ]);

        $group->devices()->attach([$dev1->id, $dev2->id]);

        $response = $this->actingAs($admin)->post('/usb-storage/deploy', [
            'action' => 'block',
            'target_type' => 'group',
            'target_group_ids' => [$group->id],
        ]);

        $deployment = Deployment::where('type', 'usb_storage')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('usb_storage', $deployment->type);
        $this->assertContains($deployment->status, ['running', 'succeeded']);
        $this->assertStringContainsString('Testing IT Group', $deployment->title);

        $targetDeviceIds = $deployment->items()->pluck('device_id')->toArray();
        $this->assertContains($dev1->id, $targetDeviceIds);
        $this->assertContains($dev2->id, $targetDeviceIds);
    }
}
