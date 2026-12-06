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

class ApplyUsbStorageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        public int $deploymentItemId
    ) {}

    public function handle(MeshCentralClientInterface $meshClient): void
    {
        $item = DeploymentItem::with(['deployment', 'device'])->find($this->deploymentItemId);
        if (!$item || !$item->deployment || !$item->device) {
            return;
        }

        if ($item->deployment->status === 'cancelled' || $item->status === 'cancelled') {
            return;
        }

        $deployment = $item->deployment;
        $device = $item->device;
        $payload = $deployment->payload ?? [];

        $action = $payload['action'] ?? 'block';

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
        $scriptPath = resource_path('scripts/windows/Set-UsbStoragePolicy.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';

        // 3. Execute PowerShell via MeshCentral
        $execResult = $meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: [
                'Action' => $action,
            ],
            timeoutSeconds: 60
        );

        $endTime = now();

        $isSuccessful = $execResult->success && (
            (!empty($execResult->parsedJson) && !empty($execResult->parsedJson['success']))
            || (str_contains($execResult->stdout, '"success":true') || str_contains($execResult->stdout, '"success": true'))
        );

        if ($isSuccessful) {
            $data = $execResult->parsedJson['data'] ?? [];
            $summaryMsg = $execResult->parsedJson['message'] ?? (
                $action === 'block'
                    ? 'Penyimpanan USB berhasil diblokir. Mouse dan keyboard tetap aktif.'
                    : 'Blokir penyimpanan USB berhasil dibuka kembali.'
            );

            $item->update([
                'status' => 'succeeded',
                'finished_at' => $endTime,
                'last_error_code' => null,
                'last_error_message' => null,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'succeeded',
                'exit_code' => 0,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => $summaryMsg,
            ]);

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'usb_storage'],
                [
                    'desired_config' => [
                        'action' => $action,
                    ],
                    'reported_config' => $data,
                    'last_verified_at' => $endTime,
                    'sync_status' => 'in_sync',
                ]
            );
        } else {
            $errorMsg = $execResult->errorMessage;
            if (empty($errorMsg) && !empty($execResult->parsedJson['message'])) {
                $errorMsg = $execResult->parsedJson['message'];
            }
            if (empty($errorMsg)) {
                $errorMsg = trim($execResult->stderr ?: $execResult->stdout) ?: 'Script eksekusi tidak mengembalikan respons sukses.';
            }

            $item->update([
                'status' => 'failed',
                'finished_at' => $endTime,
                'last_error_code' => (string)($execResult->exitCode ?? 1),
                'last_error_message' => $errorMsg,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => $execResult->exitCode ?? 1,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => $errorMsg,
                'stdout' => $execResult->stdout,
                'stderr' => $execResult->stderr,
            ]);

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'usb_storage'],
                [
                    'desired_config' => [
                        'action' => $action,
                    ],
                    'reported_config' => ['error' => $errorMsg],
                    'last_verified_at' => $endTime,
                    'sync_status' => 'drifted',
                ]
            );
        }

        $this->updateDeploymentProgress($deployment);
    }

    private function updateDeploymentProgress(Deployment $deployment): void
    {
        $total = $deployment->items()->count();
        $pending = $deployment->items()->whereIn('status', ['pending', 'running'])->count();

        if ($pending === 0 && $total > 0) {
            $failed = $deployment->items()->whereIn('status', ['failed', 'offline', 'cancelled'])->count();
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

