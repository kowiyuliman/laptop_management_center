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
use Illuminate\Support\Facades\Log;

class ApplyWallpaperJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(
        public int $deploymentItemId
    ) {}

    public function handle(MeshCentralClientInterface $meshClient): void
    {
        $item = DeploymentItem::with(['deployment.wallpaper', 'device'])->find($this->deploymentItemId);
        if (!$item || !$item->deployment || !$item->device) {
            return;
        }

        if ($item->deployment->status === 'cancelled' || $item->status === 'cancelled') {
            return;
        }

        $deployment = $item->deployment;
        $device = $item->device;
        $wallpaper = $deployment->wallpaper;

        if (!$wallpaper) {
            $item->update([
                'status' => 'failed',
                'last_error_code' => '404',
                'last_error_message' => 'Wallpaper configuration record not found.',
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

        // 1. Verify device is online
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

        // 2. Prepare optimized wallpaper for ultra-fast remote transfer (< 200 KB)
        $wallpaperService = app(\App\Services\WallpaperService::class);
        $optimized = $wallpaperService->getOptimizedWallpaper($wallpaper);
        $localPath = $optimized['path'];
        $optHash = $optimized['sha256'];
        $remoteFilename = $optimized['filename'];
        $remoteDestination = 'C:\\Windows\\Temp\\' . $remoteFilename;

        // Upload optimized file via MeshCentral to C:\Windows\Temp
        $uploaded = $meshClient->uploadFile($device->mesh_device_id, $localPath, 'C:\\Windows\\Temp');
        if (!$uploaded) {
            $errorMsg = 'Failed to upload wallpaper file to target device.';
            $item->update([
                'status' => 'failed',
                'finished_at' => now(),
                'last_error_code' => 'UPLOAD_FAIL',
                'last_error_message' => $errorMsg,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => 1002,
                'started_at' => $startTime,
                'finished_at' => now(),
                'result_summary' => $errorMsg,
            ]);

            $this->updateDeploymentProgress($deployment);
            return;
        }

        // 3. Execute PowerShell Set-Wallpaper script
        $scriptPath = resource_path('scripts/windows/Set-Wallpaper.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';
        $applyTo = $deployment->payload['apply_to'] ?? 'desktop';

        $execResult = $meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: [
                'WallpaperPath' => $remoteDestination,
                'ExpectedHash' => $optHash,
                'Style' => 'Fill',
                'ApplyTo' => $applyTo,
            ],
            timeoutSeconds: 120
        );

        $endTime = now();

        if ($execResult->success) {
            $parsed = $execResult->parsedJson;
            $scriptSuccess = !isset($parsed['success']) || $parsed['success'] === true;

            if ($scriptSuccess) {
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
                    'result_summary' => json_encode($parsed ?? ['message' => 'Success']),
                ]);

                // Update DeviceConfigState
                DeviceConfigState::updateOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'wallpaper'],
                    [
                        'desired_config' => [
                            'wallpaper_id' => $wallpaper->id,
                            'name' => $wallpaper->name,
                            'sha256' => $wallpaper->sha256,
                            'optimized_sha256' => $optHash,
                            'apply_to' => $applyTo,
                        ],
                        'reported_config' => [
                            'current_wallpaper' => $wallpaper->name,
                            'applied_path' => $parsed['data']['applied_path'] ?? $remoteDestination,
                            'applied_lockscreen' => $parsed['data']['applied_lockscreen'] ?? null,
                            'apply_to' => $applyTo,
                            'sha256' => $optHash,
                        ],
                        'last_verified_at' => $endTime,
                        'sync_status' => 'in_sync',
                    ]
                );
            } else {
                $failMsg = $parsed['message'] ?? 'PowerShell reported wallpaper failure.';
                $item->update([
                    'status' => 'failed',
                    'finished_at' => $endTime,
                    'last_error_code' => 'SCRIPT_ERR',
                    'last_error_message' => $failMsg,
                ]);

                DeploymentAttempt::create([
                    'deployment_item_id' => $item->id,
                    'attempt_number' => $attemptNumber,
                    'result' => 'failed',
                    'exit_code' => 2,
                    'started_at' => $startTime,
                    'finished_at' => $endTime,
                    'result_summary' => $failMsg,
                ]);

                DeviceConfigState::updateOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'wallpaper'],
                    [
                        'sync_status' => 'mismatch',
                        'last_verified_at' => $endTime,
                    ]
                );
            }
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
                ['device_id' => $device->id, 'config_type' => 'wallpaper'],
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

