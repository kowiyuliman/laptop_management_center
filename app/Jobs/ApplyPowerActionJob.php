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

class ApplyPowerActionJob implements ShouldQueue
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

        $action = $payload['action'] ?? 'shutdown';
        $mode = $payload['mode'] ?? 'immediate';
        $countdownSeconds = (int)($payload['countdown_seconds'] ?? 60);
        $message = $payload['message'] ?? 'PEMBERITAHUAN IT: Laptop ini dijadwalkan akan Shutdown otomatis dalam 60 detik. Harap segera simpan (save) seluruh pekerjaan Anda.';
        $scheduledTime = $payload['scheduled_time'] ?? '22:00';
        $scheduledDays = $payload['scheduled_days'] ?? 'daily';
        $force = (bool)($payload['force'] ?? true);
        $cancelTarget = $payload['cancel_target'] ?? 'all';

        $item->increment('attempt_count');
        $attemptNumber = $item->attempt_count;
        $startTime = now();

        $item->update([
            'status' => 'running',
            'started_at' => $startTime,
        ]);

        // 1. Verify connection status
        if (!$device->isOnline()) {
            $errorMsg = 'Perangkat saat ini sedang offline di MeshCentral.';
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
        $scriptPath = resource_path('scripts/windows/Set-PowerAction.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';

        // 3. Execute PowerShell via MeshCentral
        $execResult = $meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: [
                'Action' => $action,
                'Mode' => $mode,
                'CountdownSeconds' => $countdownSeconds,
                'Message' => $message,
                'ScheduledTime' => $scheduledTime,
                'ScheduledDays' => $scheduledDays,
                'Force' => $force ? 'true' : 'false',
                'CancelTarget' => $cancelTarget,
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
            $summaryMsg = $execResult->parsedJson['message'] ?? 'Perintah kontrol daya / jadwal berhasil dieksekusi.';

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

            $scheduleConfigType = ($action === 'restart')
                ? 'power_schedule_restart'
                : 'power_schedule_shutdown';

            if ($mode === 'schedule') {
                DeviceConfigState::updateOrCreate(
                    ['device_id' => $device->id, 'config_type' => $scheduleConfigType],
                    [
                        'desired_config' => [
                            'action' => $action,
                            'mode' => 'schedule',
                            'task_active' => true,
                            'countdown_seconds' => $countdownSeconds,
                            'scheduled_time' => $scheduledTime,
                            'scheduled_days' => $scheduledDays,
                            'force' => $force,
                        ],
                        'reported_config' => $data,
                        'last_verified_at' => $endTime,
                        'sync_status' => 'in_sync',
                    ]
                );
            } elseif ($action === 'cancel_schedule' || $mode === 'cancel_schedule') {
                $targets = match ($cancelTarget) {
                    'restart' => ['power_schedule_restart'],
                    'shutdown' => ['power_schedule_shutdown'],
                    default => ['power_schedule_restart', 'power_schedule_shutdown', 'power_action'],
                };

                foreach ($targets as $targetConfigType) {
                    $subAction = match ($targetConfigType) {
                        'power_schedule_restart' => 'restart',
                        'power_schedule_shutdown' => 'shutdown',
                        default => 'cancel_schedule',
                    };

                    DeviceConfigState::updateOrCreate(
                        ['device_id' => $device->id, 'config_type' => $targetConfigType],
                        [
                            'desired_config' => [
                                'action' => $subAction,
                                'mode' => 'cancel_schedule',
                                'task_active' => false,
                            ],
                            'reported_config' => $data,
                            'last_verified_at' => $endTime,
                            'sync_status' => 'in_sync',
                        ]
                    );
                }
            } else {
                DeviceConfigState::updateOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'power_action'],
                    [
                        'desired_config' => [
                            'action' => $action,
                            'mode' => $mode,
                            'countdown_seconds' => $countdownSeconds,
                            'scheduled_time' => $scheduledTime,
                            'scheduled_days' => $scheduledDays,
                            'force' => $force,
                        ],
                        'reported_config' => $data,
                        'last_verified_at' => $endTime,
                        'sync_status' => 'in_sync',
                    ]
                );
            }
        } else {
            $errorMsg = $execResult->errorMessage;
            if (empty($errorMsg) && !empty($execResult->parsedJson['message'])) {
                $errorMsg = $execResult->parsedJson['message'];
            }
            if (empty($errorMsg)) {
                $rawError = trim($execResult->stderr ?: $execResult->stdout);
                $errorMsg = $rawError ?: 'Eksekusi perintah kontrol daya gagal.';
            }

            $item->update([
                'status' => 'failed',
                'finished_at' => $endTime,
                'last_error_code' => (string)($execResult->exitCode ?: 1),
                'last_error_message' => substr($errorMsg, 0, 500),
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => $execResult->exitCode ?: 1,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => substr($errorMsg, 0, 500),
            ]);

            $failConfigType = ($mode === 'schedule')
                ? (($action === 'restart') ? 'power_schedule_restart' : 'power_schedule_shutdown')
                : 'power_action';

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => $failConfigType],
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

        if ($total > 0 && $pending === 0) {
            $succeeded = $deployment->items()->where('status', 'succeeded')->count();
            $failed = $deployment->items()->whereIn('status', ['failed', 'offline', 'cancelled'])->count();

            $finalStatus = $succeeded === $total ? 'succeeded' : ($succeeded === 0 ? 'failed' : 'partial');

            $deployment->update([
                'status' => $finalStatus,
                'finished_at' => now(),
            ]);
        } elseif ($deployment->status === 'queued') {
            $deployment->update(['status' => 'running', 'started_at' => now()]);
        }
    }
}

