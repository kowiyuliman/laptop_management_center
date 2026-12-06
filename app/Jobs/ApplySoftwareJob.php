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
use Illuminate\Support\Facades\Storage;

class ApplySoftwareJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600; // Allow sufficient time for software downloading and installation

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

        $action = $payload['action'] ?? 'install';
        $sourceType = $payload['source_type'] ?? 'winget';
        $packageId = $payload['package_id'] ?? '';
        $packageName = $payload['package_name'] ?? $payload['name'] ?? '';
        $downloadUrl = $payload['download_url'] ?? '';
        $filePath = $payload['file_path'] ?? '';
        $installerType = $payload['installer_type'] ?? 'exe';
        $customArgs = $payload['custom_args'] ?? $payload['install_args'] ?? '';
        $killProcesses = $payload['kill_processes'] ?? $payload['process_names'] ?? '';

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

        // 2. Handle File Upload if source is installer_file
        $localInstallerOnTarget = '';
        if ($sourceType === 'installer_file' && !empty($filePath)) {
            $fullLocalPath = Storage::disk('public')->path($filePath);
            if (!File::exists($fullLocalPath)) {
                $fullLocalPath = storage_path('app/' . $filePath);
            }

            if (!File::exists($fullLocalPath)) {
                $errorMsg = 'File installer tidak ditemukan pada server LMC.';
                $this->markAsFailed($item, $deployment, $startTime, 1002, $errorMsg, $attemptNumber);
                return;
            }

            $uploaded = $meshClient->uploadFile($device->mesh_device_id, $fullLocalPath, 'C:\\Windows\\Temp');
            if (!$uploaded) {
                $errorMsg = 'Gagal mentransfer file installer ke folder sementara laptop target.';
                $this->markAsFailed($item, $deployment, $startTime, 1003, $errorMsg, $attemptNumber);
                return;
            }

            $fileName = basename($fullLocalPath);
            $localInstallerOnTarget = "C:\\Windows\\Temp\\{$fileName}";
        }

        // 3. Prepare script
        $scriptPath = resource_path('scripts/windows/Manage-Software.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';

        // 4. Execute PowerShell silently via MeshCentral
        $execResult = $meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: [
                'Action' => $action,
                'SourceType' => $sourceType,
                'PackageId' => $packageId,
                'PackageName' => $packageName,
                'DownloadUrl' => $downloadUrl,
                'LocalInstallerPath' => $localInstallerOnTarget,
                'InstallerType' => $installerType,
                'CustomArgs' => $customArgs,
                'KillProcesses' => $killProcesses,
            ],
            timeoutSeconds: 450
        );

        $endTime = now();

        $isSuccessful = $execResult->success && (
            (!empty($execResult->parsedJson) && !empty($execResult->parsedJson['success']))
            || (str_contains($execResult->stdout, '"success":true') || str_contains($execResult->stdout, '"success": true'))
        );

        if ($isSuccessful) {
            $data = $execResult->parsedJson['data'] ?? [];
            $summaryMsg = $execResult->parsedJson['message'] ?? 'Operasi software berhasil dieksekusi secara silent.';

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
                ['device_id' => $device->id, 'config_type' => 'software_' . ($packageId ?: md5($packageName))],
                [
                    'desired_config' => [
                        'action' => $action,
                        'source_type' => $sourceType,
                        'package_id' => $packageId,
                        'package_name' => $packageName,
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
                $rawError = trim($execResult->stderr ?: $execResult->stdout);
                $errorMsg = $rawError ?: 'Eksekusi distribusi software gagal.';
            }

            $this->markAsFailed($item, $deployment, $startTime, $execResult->exitCode ?: 1, $errorMsg, $attemptNumber);
            return;
        }

        $this->updateDeploymentProgress($deployment);
    }

    protected function markAsFailed(DeploymentItem $item, Deployment $deployment, $startTime, int $exitCode, string $errorMsg, int $attemptNumber): void
    {
        $endTime = now();
        $item->update([
            'status' => 'failed',
            'finished_at' => $endTime,
            'last_error_code' => (string)$exitCode,
            'last_error_message' => substr($errorMsg, 0, 500),
        ]);

        DeploymentAttempt::create([
            'deployment_item_id' => $item->id,
            'attempt_number' => $attemptNumber,
            'result' => 'failed',
            'exit_code' => $exitCode,
            'started_at' => $startTime,
            'finished_at' => $endTime,
            'result_summary' => substr($errorMsg, 0, 500),
        ]);

        $this->updateDeploymentProgress($deployment);
    }

    protected function updateDeploymentProgress(Deployment $deployment): void
    {
        $deployment->refresh();

        $items = $deployment->items;
        $total = $items->count();
        $finished = $items->whereIn('status', ['succeeded', 'failed', 'offline'])->count();

        if ($finished === 0) {
            return;
        }

        if ($finished < $total) {
            if ($deployment->status !== 'running') {
                $deployment->update([
                    'status' => 'running',
                    'started_at' => $deployment->started_at ?? now(),
                ]);
            }
            return;
        }

        $succeeded = $items->where('status', 'succeeded')->count();
        $failed = $items->whereIn('status', ['failed', 'offline'])->count();

        $finalStatus = match (true) {
            $succeeded === $total => 'succeeded',
            $failed === $total => 'failed',
            default => 'partial',
        };

        $deployment->update([
            'status' => $finalStatus,
            'finished_at' => now(),
        ]);
    }
}

