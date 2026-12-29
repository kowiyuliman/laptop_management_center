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

    public function test_dashboard_overview_displays_device_compliance_matrix(): void
    {
        $admin = User::where('role', 'super_admin')->first()
            ?: User::factory()->create(['role' => 'super_admin']);

        $group = \App\Models\DeviceGroup::create([
            'name' => 'Agent Office',
            'description' => 'MeshCentral Agent Office Group',
            'mesh_group_id' => 'mesh//agent_office',
            'source' => 'meshcentral',
        ]);

        $device = Device::create([
            'mesh_device_id' => 'node//matrix_dev_1',
            'hostname' => 'LAP-MATRIX-01',
            'ip_address' => '192.168.5.11',
            'connection_status' => 'online',
        ]);
        $device->groups()->attach($group->id);

        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'password_User',
            'desired_config' => ['username' => 'User'],
            'reported_config' => ['action' => 'set', 'max_password_age_days' => 30],
            'sync_status' => 'in_sync',
            'last_verified_at' => now(),
        ]);

        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'wallpaper',
            'desired_config' => ['name' => 'Corporate Blue'],
            'reported_config' => ['current_wallpaper' => 'Corporate Blue'],
            'sync_status' => 'in_sync',
            'last_verified_at' => now(),
        ]);

        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'power_schedule_restart',
            'desired_config' => ['action' => 'restart', 'mode' => 'schedule', 'scheduled_time' => '20:00', 'scheduled_days' => 'daily'],
            'reported_config' => ['task_active' => true],
            'sync_status' => 'in_sync',
            'last_verified_at' => now(),
        ]);

        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'power_schedule_shutdown',
            'desired_config' => ['action' => 'shutdown', 'mode' => 'schedule', 'scheduled_time' => '22:00', 'scheduled_days' => 'weekdays'],
            'reported_config' => ['task_active' => true],
            'sync_status' => 'in_sync',
            'last_verified_at' => now(),
        ]);

        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'screen_lock',
            'desired_config' => ['action' => 'set', 'timeout_minutes' => 10],
            'reported_config' => [],
            'sync_status' => 'in_sync',
            'last_verified_at' => now(),
        ]);

        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'usb_storage',
            'desired_config' => ['action' => 'block'],
            'reported_config' => [],
            'sync_status' => 'in_sync',
            'last_verified_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard/Index')
            ->has('complianceSummary')
            ->has('complianceTrend.labels', 7)
            ->has('complianceTrend.series', 6)
            ->has('deviceGroups')
            ->where('deviceGroups', function ($groups) use ($group) {
                $found = collect($groups)->firstWhere('id', $group->id);
                return $found !== null
                    && $found['name'] === 'Agent Office'
                    && $found['devices_count'] === 1;
            })
            ->has('deviceComplianceMatrix')
            ->where('deviceComplianceMatrix', function ($rows) use ($group) {
                $row = collect($rows)->firstWhere('hostname', 'LAP-MATRIX-01');
                return $row !== null
                    && in_array('Agent Office', $row['groups'], true)
                    && in_array($group->id, $row['group_ids'], true)
                    && $row['password']['status'] === 'configured'
                    && $row['wallpaper']['status'] === 'configured'
                    && $row['restart_schedule']['status'] === 'active'
                    && $row['restart_schedule']['label'] === 'pk 20:00'
                    && $row['shutdown_schedule']['status'] === 'active'
                    && $row['shutdown_schedule']['label'] === 'pk 22:00'
                    && $row['screen_lock']['status'] === 'active'
                    && $row['screen_lock']['label'] === 'Aktif (10m)'
                    && $row['usb_storage']['status'] === 'blocked';
            })
        );
    }

    public function test_admin_can_scan_device_compliance_live_and_queue_scan_all(): void
    {
        $admin = User::where('role', 'super_admin')->first()
            ?: User::factory()->create(['role' => 'super_admin']);

        $device = Device::create([
            'mesh_device_id' => 'node//live_scan_dev_1',
            'hostname' => 'LAP-SCAN-01',
            'ip_address' => '192.168.5.25',
            'connection_status' => 'online',
        ]);

        // Mock MeshCentralClientInterface to return live Windows compliance audit payload
        $mockResult = \App\Integrations\MeshCentral\DTOs\CommandExecutionResult::successful(
            stdout: '{}',
            parsedJson: [
                'success' => true,
                'message' => 'Audit kepatuhan perangkat selesai.',
                'data' => [
                    'password' => ['configured' => true, 'cleared' => false, 'username' => 'User', 'never_expires' => false],
                    'wallpaper' => ['configured' => true, 'wallpaper_path' => 'C:\\ProgramData\\LMC\\Wallpapers\\lmc_wp_abc123.jpg'],
                    'restart_schedule' => ['active' => true, 'scheduled_time' => '20:00', 'scheduled_days' => 'daily'],
                    'shutdown_schedule' => ['active' => true, 'scheduled_time' => '22:00', 'scheduled_days' => 'weekdays'],
                    'screen_lock' => ['active' => true, 'timeout_minutes' => 5],
                    'usb_storage' => ['blocked' => true, 'usbstor_start' => 4],
                ],
            ]
        );

        $mockClient = \Mockery::mock(\App\Integrations\MeshCentral\MeshCentralClientInterface::class);
        $mockClient->shouldReceive('runPowerShell')->once()->andReturn($mockResult);
        $this->app->instance(\App\Integrations\MeshCentral\MeshCentralClientInterface::class, $mockClient);

        $response = $this->actingAs($admin)->post("/dashboard/scan/{$device->id}");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $device->refresh()->load('configStates');
        $states = $device->configStates->keyBy('config_type');

        $this->assertNotNull($states->get('password_User'));
        $this->assertNotNull($states->get('wallpaper'));
        $this->assertEquals('20:00', $states->get('power_schedule_restart')->desired_config['scheduled_time']);
        $this->assertEquals('22:00', $states->get('power_schedule_shutdown')->desired_config['scheduled_time']);
        $this->assertEquals(5, $states->get('screen_lock')->desired_config['timeout_minutes']);
        $this->assertEquals('block', $states->get('usb_storage')->desired_config['action']);

        \Illuminate\Support\Facades\Queue::fake();
        $scanAllRes = $this->actingAs($admin)->post('/dashboard/scan-all');
        $scanAllRes->assertRedirect();
        $scanAllRes->assertSessionHas('success');
        \Illuminate\Support\Facades\Queue::assertPushedOn('compliance', \App\Jobs\ScanDeviceComplianceJob::class);

        $stopRes = $this->actingAs($admin)->post('/dashboard/scan-stop');
        $stopRes->assertRedirect();
        $stopRes->assertSessionHas('success');
    }

    public function test_inventory_mapper_uses_meshagent_bitmask_for_online_status(): void
    {
        $agentOnline = \App\Integrations\MeshCentral\InventoryMapper::mapDevice(['_id' => 'node//1', 'name' => 'PC1', 'conn' => 1]);
        $agentAndAmt = \App\Integrations\MeshCentral\InventoryMapper::mapDevice(['_id' => 'node//2', 'name' => 'PC2', 'conn' => 5]);
        $amtOnlyOffline = \App\Integrations\MeshCentral\InventoryMapper::mapDevice(['_id' => 'node//3', 'name' => 'PC3', 'conn' => 4]);
        $allOffline = \App\Integrations\MeshCentral\InventoryMapper::mapDevice(['_id' => 'node//4', 'name' => 'PC4', 'conn' => 0]);

        $this->assertEquals('online', $agentOnline['connection_status']);
        $this->assertEquals('online', $agentAndAmt['connection_status']);
        $this->assertEquals('offline', $amtOnlyOffline['connection_status']);
        $this->assertEquals('offline', $allOffline['connection_status']);
    }

    public function test_inventory_sync_hard_deletes_devices_removed_from_meshcentral(): void
    {
        $group = \App\Models\DeviceGroup::create([
            'name' => 'Agent',
            'mesh_group_id' => 'mesh//grp_agent',
            'source' => 'meshcentral',
        ]);

        $oldDevice = Device::create([
            'mesh_device_id' => 'node//old_lap_0001',
            'mesh_group_id' => 'mesh//grp_agent',
            'hostname' => 'LAP-0001 - Ediana Gradia',
            'ip_address' => '192.168.2.18',
            'connection_status' => 'offline',
        ]);
        $oldDevice->groups()->attach($group->id);

        $mockClient = \Mockery::mock(\App\Integrations\MeshCentral\MeshCentralClientInterface::class);
        $mockClient->shouldReceive('listDeviceGroups')->once()->andReturn([
            ['_id' => 'mesh//grp_agent', 'name' => 'Agent'],
        ]);
        $mockClient->shouldReceive('listDevices')->once()->andReturn([
            [
                '_id' => 'node//new_lap_0001',
                'meshid' => 'mesh//grp_agent',
                'name' => 'LAP-0001 - Gayuh Rahmatdani',
                'ip' => '192.168.2.30',
                'conn' => 1,
            ],
        ]);
        $this->app->instance(\App\Integrations\MeshCentral\MeshCentralClientInterface::class, $mockClient);

        $run = app(\App\Services\InventoryService::class)->syncInventory();
        $this->assertEquals('succeeded', $run->status);

        // Old device is completely gone (hard-deleted), including trashed & pivot
        $this->assertNull(Device::withTrashed()->find($oldDevice->id));
        $this->assertEquals(0, \Illuminate\Support\Facades\DB::table('device_group_members')->where('device_id', $oldDevice->id)->count());

        // Only the active MeshCentral device exists for LAP-0001
        $lap0001 = Device::withTrashed()->where('hostname', 'like', '%LAP-0001%')->get();
        $this->assertCount(1, $lap0001);
        $this->assertEquals('LAP-0001 - Gayuh Rahmatdani', $lap0001->first()->hostname);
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

    public function test_scan_live_immediately_invalidates_deleted_scripts_and_policies_on_target(): void
    {
        $admin = User::where('role', 'super_admin')->first()
            ?: User::factory()->create(['role' => 'super_admin']);

        $scriptContent = file_get_contents(resource_path('scripts/windows/Get-DeviceComplianceState.ps1'));
        $this->assertStringContainsString('run_power_schedule_restart.ps1', $scriptContent);
        $this->assertStringContainsString('run_power_schedule_shutdown.ps1', $scriptContent);
        $this->assertStringContainsString('LmcAutoLockWatcher.ps1', $scriptContent);
        $this->assertStringContainsString('lock_config.json', $scriptContent);
        $this->assertStringContainsString('Test-LmcWallpaperFile', $scriptContent);

        $device = Device::create([
            'mesh_device_id' => 'node//tampered_target_1',
            'hostname' => 'LAP-TAMPER-01',
            'ip_address' => '192.168.5.99',
            'connection_status' => 'online',
        ]);

        // Seed all 6 policies (including legacy power_action) as previously deployed & active
        $past = now()->subHour();
        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'password_User',
            'desired_config' => ['username' => 'User'],
            'reported_config' => ['action' => 'set'],
            'sync_status' => 'in_sync',
            'last_verified_at' => $past,
        ]);
        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'wallpaper',
            'desired_config' => ['name' => 'Corporate Blue'],
            'reported_config' => ['current_wallpaper' => 'Corporate Blue'],
            'sync_status' => 'in_sync',
            'last_verified_at' => $past,
        ]);
        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'power_schedule_restart',
            'desired_config' => ['action' => 'restart', 'mode' => 'schedule', 'scheduled_time' => '20:00', 'scheduled_days' => 'daily'],
            'reported_config' => ['task_active' => true],
            'sync_status' => 'in_sync',
            'last_verified_at' => $past,
        ]);
        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'power_action',
            'desired_config' => ['action' => 'shutdown', 'mode' => 'schedule', 'scheduled_time' => '22:00', 'scheduled_days' => 'daily'],
            'reported_config' => ['task_active' => true],
            'sync_status' => 'in_sync',
            'last_verified_at' => $past,
        ]);
        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'screen_lock',
            'desired_config' => ['action' => 'set', 'timeout_minutes' => 5],
            'reported_config' => ['active' => true],
            'sync_status' => 'in_sync',
            'last_verified_at' => $past,
        ]);
        \App\Models\DeviceConfigState::create([
            'device_id' => $device->id,
            'config_type' => 'usb_storage',
            'desired_config' => ['action' => 'block'],
            'reported_config' => ['blocked' => true],
            'sync_status' => 'in_sync',
            'last_verified_at' => $past,
        ]);

        // Simulate Scan Live after C:\ProgramData\LMC scripts/files & OS policies were deleted on target laptop
        $tamperedScanResult = \App\Integrations\MeshCentral\DTOs\CommandExecutionResult::successful(
            stdout: '{}',
            parsedJson: [
                'success' => true,
                'message' => 'Audit kepatuhan perangkat selesai.',
                'data' => [
                    'password' => ['configured' => false, 'cleared' => true, 'username' => 'AdminLaptop', 'never_expires' => false],
                    'wallpaper' => ['configured' => false, 'wallpaper_path' => null],
                    'restart_schedule' => ['active' => false, 'scheduled_time' => null, 'scheduled_days' => 'daily'],
                    'shutdown_schedule' => ['active' => false, 'scheduled_time' => null, 'scheduled_days' => 'daily'],
                    'screen_lock' => ['active' => false, 'timeout_minutes' => null],
                    'usb_storage' => ['blocked' => false, 'usbstor_start' => 3],
                ],
            ]
        );

        $mockClient = \Mockery::mock(\App\Integrations\MeshCentral\MeshCentralClientInterface::class);
        $mockClient->shouldReceive('runPowerShell')->once()->andReturn($tamperedScanResult);
        $this->app->instance(\App\Integrations\MeshCentral\MeshCentralClientInterface::class, $mockClient);

        $scanRes = $this->actingAs($admin)->post("/dashboard/scan/{$device->id}");
        $scanRes->assertRedirect();
        $scanRes->assertSessionHas('success');

        $dashRes = $this->actingAs($admin)->get('/dashboard');
        $dashRes->assertOk();
        $dashRes->assertInertia(fn ($page) => $page
            ->where('deviceComplianceMatrix', function ($rows) {
                $row = collect($rows)->firstWhere('hostname', 'LAP-TAMPER-01');
                return $row !== null
                    && $row['password']['status'] === 'cleared'
                    && $row['password']['label'] === 'Tanpa Sandi'
                    && $row['wallpaper']['status'] === 'removed'
                    && $row['wallpaper']['label'] === 'Nonaktif'
                    && $row['restart_schedule']['status'] === 'cancelled'
                    && $row['restart_schedule']['label'] === 'Nonaktif'
                    && $row['shutdown_schedule']['status'] === 'cancelled'
                    && $row['shutdown_schedule']['label'] === 'Nonaktif'
                    && $row['screen_lock']['status'] === 'disabled'
                    && $row['screen_lock']['label'] === 'Nonaktif'
                    && $row['usb_storage']['status'] === 'unblocked'
                    && $row['usb_storage']['label'] === 'Terbuka';
            })
        );
    }
}
