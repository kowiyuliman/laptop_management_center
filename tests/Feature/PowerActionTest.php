<?php

namespace Tests\Feature;

use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PowerActionTest extends TestCase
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

    public function test_admin_can_view_power_actions_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/power-actions');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('PowerActions/Index'));
    }

    public function test_admin_can_deploy_immediate_shutdown(): void
    {
        $device = Device::create([
            'mesh_device_id' => 'node//power_dev_1',
            'hostname' => 'LAP-POWER-01',
            'ip_address' => '192.168.1.50',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'shutdown',
            'mode' => 'immediate',
            'countdown_seconds' => 60,
            'force' => true,
            'message' => 'Harap segera simpan seluruh pekerjaan Anda.',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ]);

        $deployment = Deployment::where('type', 'power_action')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));
        $response->assertSessionHas('success');

        $this->assertEquals('power_action', $deployment->type);
        $this->assertStringContainsString('Shutdown Masal Segera', $deployment->title);
        $this->assertEquals('shutdown', $deployment->payload['action']);
        $this->assertEquals('immediate', $deployment->payload['mode']);
        $this->assertEquals(60, $deployment->payload['countdown_seconds']);
        $this->assertTrue($deployment->payload['force']);

        $this->assertCount(1, $deployment->items);
        $this->assertEquals($device->id, $deployment->items->first()->device_id);
    }

    public function test_admin_can_deploy_scheduled_restart(): void
    {
        $group = DeviceGroup::create([
            'name' => 'Ruang Staff',
            'mesh_group_id' => 'mesh//staff_group_1',
        ]);

        $device = Device::create([
            'mesh_device_id' => 'node//power_dev_2',
            'hostname' => 'LAP-POWER-02',
            'ip_address' => '192.168.10.15',
            'connection_status' => 'online',
        ]);

        $group->devices()->attach($device->id);

        $response = $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'restart',
            'mode' => 'schedule',
            'scheduled_time' => '22:00',
            'scheduled_days' => 'weekdays',
            'force' => true,
            'target_type' => 'group',
            'target_group_ids' => [$group->id],
        ]);

        $deployment = Deployment::where('type', 'power_action')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));

        $this->assertEquals('restart', $deployment->payload['action']);
        $this->assertEquals('schedule', $deployment->payload['mode']);
        $this->assertEquals('22:00', $deployment->payload['scheduled_time']);
        $this->assertEquals('weekdays', $deployment->payload['scheduled_days']);
        $this->assertStringContainsString('Jadwal Rutin Restart Otomatis', $deployment->title);

        $targetDeviceIds = $deployment->items()->pluck('device_id')->toArray();
        $this->assertContains($device->id, $targetDeviceIds);
    }

    public function test_admin_can_deploy_cancel_schedule(): void
    {
        $device = Device::create([
            'mesh_device_id' => 'node//power_dev_3',
            'hostname' => 'LAP-POWER-03',
            'ip_address' => '192.168.1.60',
            'connection_status' => 'online',
        ]);

        $response = $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'cancel_schedule',
            'mode' => 'cancel_schedule',
            'target_type' => 'all',
        ]);

        $deployment = Deployment::where('type', 'power_action')->latest()->first();
        $this->assertNotNull($deployment);
        $response->assertRedirect(route('deployments.show', $deployment->id));

        $this->assertEquals('cancel_schedule', $deployment->payload['action']);
        $this->assertEquals('cancel_schedule', $deployment->payload['mode']);
        $this->assertStringContainsString('Batalkan', $deployment->title);
    }

    public function test_admin_can_deploy_separate_restart_and_shutdown_schedules_on_same_device(): void
    {
        $device = Device::create([
            'mesh_device_id' => 'node//power_dev_dual',
            'hostname' => 'LAP-POWER-DUAL',
            'ip_address' => '192.168.1.77',
            'connection_status' => 'online',
        ]);

        // 1. Deploy Restart schedule at 20:00
        $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'restart',
            'mode' => 'schedule',
            'scheduled_time' => '20:00',
            'scheduled_days' => 'daily',
            'force' => true,
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ])->assertRedirect();

        $restartDeployment = Deployment::where('type', 'power_action')->latest('id')->first();
        (new \App\Jobs\ApplyPowerActionJob($restartDeployment->items()->first()->id))
            ->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        // 2. Deploy Shutdown schedule at 22:00
        $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'shutdown',
            'mode' => 'schedule',
            'scheduled_time' => '22:00',
            'scheduled_days' => 'daily',
            'force' => true,
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ])->assertRedirect();

        $shutdownDeployment = Deployment::where('type', 'power_action')->latest('id')->first();
        (new \App\Jobs\ApplyPowerActionJob($shutdownDeployment->items()->first()->id))
            ->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        // Both schedules must exist independently on the same device
        $device->refresh()->load(['powerRestartScheduleState', 'powerShutdownScheduleState']);
        $this->assertNotNull($device->powerRestartScheduleState);
        $this->assertNotNull($device->powerShutdownScheduleState);
        $this->assertEquals('20:00', $device->powerRestartScheduleState->desired_config['scheduled_time']);
        $this->assertEquals('schedule', $device->powerRestartScheduleState->desired_config['mode']);
        $this->assertEquals('22:00', $device->powerShutdownScheduleState->desired_config['scheduled_time']);
        $this->assertEquals('schedule', $device->powerShutdownScheduleState->desired_config['mode']);

        // 3. Cancel only Restart schedule; Shutdown schedule must remain active
        $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'cancel_schedule',
            'mode' => 'cancel_schedule',
            'cancel_target' => 'restart',
            'target_type' => 'devices',
            'target_device_ids' => [$device->id],
        ])->assertRedirect();

        $cancelDeployment = Deployment::where('type', 'power_action')->latest('id')->first();
        (new \App\Jobs\ApplyPowerActionJob($cancelDeployment->items()->first()->id))
            ->handle(app(\App\Integrations\MeshCentral\MeshCentralClientInterface::class));

        $device->refresh()->load(['powerRestartScheduleState', 'powerShutdownScheduleState']);
        $this->assertEquals('cancel_schedule', $device->powerRestartScheduleState->desired_config['mode']);
        $this->assertEquals('schedule', $device->powerShutdownScheduleState->desired_config['mode']);
    }

    public function test_deploy_validation_fails_for_invalid_action(): void
    {
        $response = $this->actingAs($this->admin)->post('/power-actions/deploy', [
            'action' => 'invalid_action',
            'mode' => 'immediate',
            'target_type' => 'all',
        ]);

        $response->assertSessionHasErrors(['action']);
    }
}

