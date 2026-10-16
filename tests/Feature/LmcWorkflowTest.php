<?php

namespace Tests\Feature;

use App\DTOs\DeploymentRequest;
use App\Jobs\ApplyPowerProfileJob;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\PowerProfile;
use App\Models\User;
use App\Services\DeploymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmcWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_access_dashboard_and_inventory(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        if (!$admin) {
            $admin = User::factory()->create(['role' => 'super_admin']);
        }

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Laptop Mgmt');
        $response->assertSee('Total Perangkat');

        $invResponse = $this->actingAs($admin)->get('/devices');
        $invResponse->assertStatus(200);
        $invResponse->assertSee('Device Inventory');
    }

    public function test_power_profile_deployment_workflow(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $profile = PowerProfile::first();
        $targetDevices = Device::take(5)->pluck('id')->toArray();

        $deploymentService = app(DeploymentService::class);
        $request = new DeploymentRequest(
            type: 'power_profile',
            title: 'Test Automated Power Profile Deployment',
            targetType: 'devices',
            targetDeviceIds: $targetDevices,
            powerProfileId: $profile->id,
            userId: $admin->id,
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($request);

        $this->assertInstanceOf(Deployment::class, $deployment);
        $this->assertEquals(5, $deployment->items()->count());

        // Process one item directly with ApplyPowerProfileJob
        $item = $deployment->items()->first();
        $job = new ApplyPowerProfileJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertContains($item->status, ['succeeded', 'offline']);
        $this->assertGreaterThan(0, $item->attempts()->count());
    }

    public function test_admin_can_delete_power_profile(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $profile = PowerProfile::create([
            'name' => 'Temporary Profile To Delete',
            'ac_screen_timeout' => 10,
            'ac_sleep_timeout' => 20,
            'dc_screen_timeout' => 5,
            'dc_sleep_timeout' => 10,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('power-profiles.destroy', $profile->id));
        $response->assertRedirect(route('power-profiles.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('power_profiles', ['id' => $profile->id]);
    }

    public function test_admin_can_update_power_profile(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $profile = PowerProfile::create([
            'name' => 'Profile To Update',
            'ac_screen_timeout' => 10,
            'ac_sleep_timeout' => 20,
            'dc_screen_timeout' => 5,
            'dc_sleep_timeout' => 10,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('power-profiles.update', $profile->id), [
            'name' => 'Updated Profile Name',
            'description' => 'Updated description',
            'ac_screen_timeout' => 12,
            'ac_sleep_timeout' => 25,
            'dc_screen_timeout' => 4,
            'dc_sleep_timeout' => 12,
        ]);
        $response->assertRedirect(route('power-profiles.index'));
        $this->assertDatabaseHas('power_profiles', ['id' => $profile->id, 'name' => 'Updated Profile Name']);
    }

    public function test_wallpaper_deployment_and_retry(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $wallpaper = \App\Models\Wallpaper::first();
        $targetDevices = Device::take(3)->pluck('id')->toArray();

        $deploymentService = app(DeploymentService::class);
        $request = new DeploymentRequest(
            type: 'wallpaper',
            title: 'Test Automated Wallpaper Deployment',
            targetType: 'devices',
            targetDeviceIds: $targetDevices,
            wallpaperId: $wallpaper->id,
            userId: $admin->id,
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($request);
        $this->assertEquals(3, $deployment->items()->count());

        $item = $deployment->items()->first();
        $job = new \App\Jobs\ApplyWallpaperJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertContains($item->status, ['succeeded', 'offline']);

        // Test retry failed
        $item->update(['status' => 'failed']);
        $retriedCount = $deploymentService->retryFailed($deployment->id, $admin->id);
        $this->assertGreaterThan(0, $retriedCount);
    }

    public function test_wallpaper_lockscreen_deployment_options(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $wallpaper = \App\Models\Wallpaper::first();
        $device = Device::first();

        // 1. Post deploy with apply_to = lockscreen
        $response = $this->actingAs($admin)->post(route('wallpapers.deploy'), [
            'wallpaper_id' => $wallpaper->id,
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
            'apply_to' => 'lockscreen',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $deployment = \App\Models\Deployment::where('type', 'wallpaper')->latest('id')->first();
        $this->assertNotNull($deployment);
        $this->assertStringContainsString('[Lock Screen]', $deployment->title);
        $this->assertEquals('lockscreen', $deployment->payload['apply_to'] ?? null);

        // Run the job
        $item = $deployment->items()->first();
        $job = new \App\Jobs\ApplyWallpaperJob($item->id);
        $job->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $item->refresh();
        $this->assertContains($item->status, ['succeeded', 'offline']);

        if ($item->status === 'succeeded') {
            $configState = \App\Models\DeviceConfigState::where('device_id', $device->id)
                ->where('config_type', 'wallpaper')
                ->first();
            $this->assertNotNull($configState);
            $this->assertEquals('lockscreen', $configState->desired_config['apply_to'] ?? null);
            $this->assertEquals('lockscreen', $configState->reported_config['apply_to'] ?? null);
        }
    }

    public function test_export_csv_endpoints(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        $devicesCsv = $this->actingAs($admin)->get('/reports/export-devices');
        $devicesCsv->assertStatus(200);
        $devicesCsv->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $auditCsv = $this->actingAs($admin)->get('/reports/export-audit');
        $auditCsv->assertStatus(200);
        $auditCsv->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
