<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\SoftwarePackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftwareDeploymentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'super_admin')->first()
            ?: User::factory()->create(['role' => 'super_admin']);
    }

    public function test_admin_can_view_software_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/software');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Software/Index'));
    }

    public function test_admin_can_create_software_package(): void
    {
        $response = $this->actingAs($this->admin)->post('/software/packages', [
            'name' => 'Visual Studio Code',
            'version' => 'Latest',
            'category' => 'Developer',
            'description' => 'Code editor yang kuat dan populer.',
            'source_type' => 'winget',
            'package_id' => 'Microsoft.VisualStudioCode',
            'installer_type' => 'exe',
            'install_args' => '--silent --accept-package-agreements',
            'uninstall_args' => '--silent',
            'process_names' => 'Code',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('software_packages', [
            'name' => 'Visual Studio Code',
            'package_id' => 'Microsoft.VisualStudioCode',
            'category' => 'Developer',
        ]);
    }

    public function test_admin_can_deploy_install_software(): void
    {
        $device = Device::create([
            'mesh_device_id' => 'node//soft_dev_1',
            'hostname' => 'LAP-SOFT-01',
            'ip_address' => '192.168.1.100',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($this->admin)->post('/software/deploy', [
            'action' => 'install',
            'source_type' => 'winget',
            'name' => 'Google Chrome',
            'package_id' => 'Google.Chrome',
            'kill_processes' => 'chrome,GoogleUpdate',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'software')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('software', $deployment->type);
        $this->assertStringContainsString('Install (Pasang) Google Chrome', $deployment->title);
        $this->assertEquals('install', $deployment->payload['action']);
        $this->assertEquals('winget', $deployment->payload['source_type']);
        $this->assertEquals('Google.Chrome', $deployment->payload['package_id']);
        $this->assertEquals('chrome,GoogleUpdate', $deployment->payload['kill_processes']);

        $this->assertCount(1, $deployment->items);
        $this->assertEquals($device->id, $deployment->items->first()->device_id);
    }

    public function test_admin_can_deploy_uninstall_software(): void
    {
        $group = DeviceGroup::create([
            'name' => 'Ruang Akuntansi',
            'mesh_group_id' => 'mesh//accounting_group_1',
        ]);

        $device = Device::create([
            'mesh_device_id' => 'node//soft_dev_2',
            'hostname' => 'LAP-SOFT-02',
            'ip_address' => '192.168.10.20',
            'connection_status' => 'online',
        ]);

        $group->devices()->attach($device->id);

        $response = $this->actingAs($this->admin)->post('/software/deploy', [
            'action' => 'uninstall',
            'source_type' => 'registry',
            'name' => 'AnyDesk',
            'package_id' => 'AnyDesk',
            'kill_processes' => 'AnyDesk',
            'target_type' => 'group',
            'target_group_ids' => [$group->id],
        ]);

        $deployment = Deployment::where('type', 'software')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));

        $this->assertEquals('software', $deployment->type);
        $this->assertStringContainsString('Uninstall (Copot) AnyDesk', $deployment->title);
        $this->assertEquals('uninstall', $deployment->payload['action']);
        $this->assertEquals('registry', $deployment->payload['source_type']);
    }

    public function test_admin_can_delete_software_package(): void
    {
        $pkg = SoftwarePackage::create([
            'name' => 'Temp Package To Delete',
            'source_type' => 'winget',
            'package_id' => 'Temp.Package',
        ]);

        $response = $this->actingAs($this->admin)->delete("/software/packages/{$pkg->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('software_packages', [
            'id' => $pkg->id,
        ]);
    }
}

