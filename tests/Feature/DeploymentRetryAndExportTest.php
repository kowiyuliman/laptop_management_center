<?php

namespace Tests\Feature;

use App\Jobs\RetryDeploymentItemJob;
use App\Models\Deployment;
use App\Models\DeploymentItem;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DeploymentRetryAndExportTest extends TestCase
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

    public function test_deployment_auto_reconciles_status_when_all_items_are_finished(): void
    {
        $deployment = Deployment::create([
            'type' => 'usb_storage',
            'title' => 'Test USB Storage',
            'status' => 'running',
            'created_by' => $this->admin->id,
        ]);

        $device1 = Device::create([
            'hostname' => 'LAPTOP-01',
            'mesh_device_id' => 'mesh-01',
            'connection_status' => 'online',
        ]);

        $device2 = Device::create([
            'hostname' => 'LAPTOP-02',
            'mesh_device_id' => 'mesh-02',
            'connection_status' => 'offline',
        ]);

        DeploymentItem::create([
            'deployment_id' => $deployment->id,
            'device_id' => $device1->id,
            'status' => 'succeeded',
        ]);

        DeploymentItem::create([
            'deployment_id' => $deployment->id,
            'device_id' => $device2->id,
            'status' => 'offline',
        ]);

        // Viewing the deployment should reconcile status from 'running' to 'partial'
        $response = $this->actingAs($this->admin)->get("/deployments/{$deployment->id}");
        $response->assertStatus(200);

        $this->assertEquals('partial', $deployment->fresh()->status);
        $this->assertNotNull($deployment->fresh()->finished_at);
    }

    public function test_admin_can_retry_single_deployment_item(): void
    {
        Queue::fake([RetryDeploymentItemJob::class]);

        $deployment = Deployment::create([
            'type' => 'usb_storage',
            'title' => 'Test USB Storage',
            'status' => 'partial',
            'created_by' => $this->admin->id,
        ]);

        $device = Device::create([
            'hostname' => 'LAPTOP-FAIL',
            'mesh_device_id' => 'mesh-fail',
            'connection_status' => 'online',
        ]);

        $item = DeploymentItem::create([
            'deployment_id' => $deployment->id,
            'device_id' => $device->id,
            'status' => 'failed',
            'last_error_message' => 'Connection timeout',
        ]);

        $response = $this->actingAs($this->admin)->post("/deployments/{$deployment->id}/items/{$item->id}/retry");
        $response->assertRedirect();

        Queue::assertPushed(RetryDeploymentItemJob::class, function ($job) use ($item) {
            return $job->deploymentItemId === $item->id;
        });

        $this->assertEquals('running', $deployment->fresh()->status);
    }

    public function test_admin_can_export_deployment_csv_filtered_by_problem_status(): void
    {
        $deployment = Deployment::create([
            'type' => 'screen_lock',
            'title' => 'Test Export',
            'status' => 'partial',
            'created_by' => $this->admin->id,
        ]);

        $devOk = Device::create(['hostname' => 'LAPTOP-OK', 'mesh_device_id' => 'mesh-ok', 'connection_status' => 'online']);
        $devFail = Device::create(['hostname' => 'LAPTOP-ERR', 'mesh_device_id' => 'mesh-err', 'connection_status' => 'online']);
        $devOff = Device::create(['hostname' => 'LAPTOP-OFF', 'mesh_device_id' => 'mesh-off', 'connection_status' => 'offline']);

        DeploymentItem::create(['deployment_id' => $deployment->id, 'device_id' => $devOk->id, 'status' => 'succeeded']);
        DeploymentItem::create(['deployment_id' => $deployment->id, 'device_id' => $devFail->id, 'status' => 'failed', 'last_error_message' => 'Error occurred']);
        DeploymentItem::create(['deployment_id' => $deployment->id, 'device_id' => $devOff->id, 'status' => 'offline', 'last_error_message' => 'Device offline']);

        // Export problem devices (failed and offline)
        $response = $this->actingAs($this->admin)->get("/reports/export-deployment/{$deployment->id}?status=problem");
        $response->assertStatus(200);

        $content = $response->streamedContent();
        $this->assertStringContainsString('LAPTOP-ERR', $content);
        $this->assertStringContainsString('LAPTOP-OFF', $content);
        $this->assertStringNotContainsString('LAPTOP-OK', $content);
    }
}

