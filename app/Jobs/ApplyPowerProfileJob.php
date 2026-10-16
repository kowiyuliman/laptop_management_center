<?php

namespace App\Jobs;

use App\Integrations\MeshCentral\MeshCentralClientInterface;
use App\Models\Deployment;
use App\Models\DeploymentAttempt;
use App\Models\DeploymentItem;
use App\Models\DeviceConfigState;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;

class ApplyPowerProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        public int $deploymentItemId
    ) {}

    public function handle(MeshCentralClientInterface $meshClient): void
    {
        $item = DeploymentItem::with(['deployment.powerProfile', 'device'])->find($this->deploymentItemId);
        if (!$item || !$item->deployment || !$item->device) {
            return;
        }

        if ($item->deployment->status === 'cancelled' || $item->status === 'cancelled') {
            return;
        }

        $deployment = $item->deployment;
        $device = $item->device;
        $profile = $deployment->powerProfile;

        if (!$profile) {
            $item->update([
                'status' => 'failed',
                'last_error_code' => '404',
                'last_error_message' => 'Power profile configuration not found.',
            ]);
            return;
        }

        $item->increment('attempt_count');
        $attemptNumber = $item->attempt_count;
        $startTime = now();

        $item->update([
            'status' => 'running',
            'started_at' => $startTime,
        ]);

        // 1. Verify connection status
        if (!$device->isOnline()) {
            $errorMsg = 'Device is currently offline in MeshCentral.';
            $item->update([
                'status' => 'offline',
                'finished_at' => now(),
                'last_error_code' => 'OFFLINE',
                'last_error_message' => $errorMsg,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => 1001,
                'started_at' => $startTime,
                'finished_at' => now(),
                'result_summary' => $errorMsg,
            ]);

            $this->updateDeploymentProgress($deployment);
            return;
        }

        // 2. Prepare script
        $scriptPath = resource_path('scripts/windows/Set-PowerProfile.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';

        $execResult = $meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: [
                'AcScreenTimeout' => $profile->ac_screen_timeout,
                'AcSleepTimeout' => $profile->ac_sleep_timeout,
                'DcScreenTimeout' => $profile->dc_screen_timeout,
                'DcSleepTimeout' => $profile->dc_sleep_timeout,
            ],
            timeoutSeconds: 60
        );

        $endTime = now();

        if ($execResult->success) {
            $data = $execResult->parsedJson['data'] ?? [];
            $gpoDetected = (bool)($data['gpo_override_detected'] ?? false);

            $item->update([
                'status' => 'succeeded',
                'finished_at' => $endTime,
                'last_error_code' => null,
                'last_error_message' => $gpoDetected ? 'Applied, but Group Policy override detected.' : null,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'succeeded',
                'exit_code' => 0,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => json_encode($data),
            ]);

            // Update DeviceConfigState
            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'power_profile'],
                [
                    'desired_config' => $profile->toConfigPayload(),
                    'reported_config' => $data['applied'] ?? $profile->toConfigPayload(),
                    'last_verified_at' => $endTime,
                    'sync_status' => $gpoDetected ? 'overridden_by_policy' : 'in_sync',
                ]
            );
        } else {
            $item->update([
                'status' => 'failed',
                'finished_at' => $endTime,
                'last_error_code' => (string)$execResult->exitCode,
                'last_error_message' => $execResult->errorMessage ?: 'Execution failed.',
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => $execResult->exitCode,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => $execResult->errorMessage,
            ]);

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'power_profile'],
                [
                    'sync_status' => 'mismatch',
                    'last_verified_at' => $endTime,
                ]
            );
        }

        $this->updateDeploymentProgress($deployment);
    }

    protected function updateDeploymentProgress(Deployment $deployment): void
    {
        $total = $deployment->items()->count();
        $pending = $deployment->items()->whereIn('status', ['pending', 'running'])->count();

        if ($pending === 0 && $total > 0) {
            $failed = $deployment->items()->whereIn('status', ['failed', 'offline'])->count();
            $succeeded = $deployment->items()->where('status', 'succeeded')->count();

            $finalStatus = 'succeeded';
            if ($succeeded === 0) {
                $finalStatus = 'failed';
            } elseif ($failed > 0) {
                $finalStatus = 'partial';
            }

            $deployment->update([
                'status' => $finalStatus,
                'finished_at' => now(),
            ]);
        } elseif ($deployment->status === 'queued') {
            $deployment->update(['status' => 'running', 'started_at' => now()]);
        }
    }
}

