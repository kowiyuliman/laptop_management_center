<?php

namespace App\Services;

use App\DTOs\DeploymentRequest;
use App\Jobs\ProcessDeploymentJob;
use App\Jobs\RetryDeploymentItemJob;
use App\Models\Deployment;
use App\Models\DeploymentItem;
use App\Models\Device;
use App\Models\DeviceGroup;
use Illuminate\Support\Facades\DB;

class DeploymentService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Resolves target device IDs based on DeploymentRequest.
     *
     * @return array<int>
     */
    public function resolveTargetDeviceIds(DeploymentRequest $request): array
    {
        if ($request->targetType === 'all') {
            return Device::pluck('id')->toArray();
        }

        if ($request->targetType === 'room') {
            $rooms = !empty($request->targetRoomNumbers)
                ? $request->targetRoomNumbers
                : ($request->targetRoomNumber !== null && $request->targetRoomNumber !== '' ? [$request->targetRoomNumber] : []);

            if (!empty($rooms)) {
                return Device::where(function ($q) use ($rooms) {
                    foreach ($rooms as $room) {
                        $q->orWhere('ip_address', 'like', "192.168.{$room}.%");
                    }
                })->pluck('id')->toArray();
            }
        }

        if ($request->targetType === 'group' && !empty($request->targetGroupIds)) {
            $fromPivot = DB::table('device_group_members')
                ->whereIn('device_group_id', $request->targetGroupIds)
                ->pluck('device_id')
                ->toArray();

            $meshGroupIds = DeviceGroup::whereIn('id', $request->targetGroupIds)
                ->whereNotNull('mesh_group_id')
                ->pluck('mesh_group_id')
                ->toArray();

            $fromColumn = !empty($meshGroupIds)
                ? Device::whereIn('mesh_group_id', $meshGroupIds)->pluck('id')->toArray()
                : [];

            $candidateIds = array_values(array_unique(array_merge($fromPivot, $fromColumn)));
            return empty($candidateIds)
                ? []
                : Device::whereIn('id', $candidateIds)->pluck('id')->toArray();
        }

        if ($request->targetType === 'devices' && !empty($request->targetDeviceIds)) {
            return Device::whereIn('id', $request->targetDeviceIds)->pluck('id')->toArray();
        }

        return [];
    }

    /**
     * Creates and optionally launches a deployment workflow.
     */
    public function createAndDispatch(DeploymentRequest $request): Deployment
    {
        $targetDeviceIds = $this->resolveTargetDeviceIds($request);
        if (empty($targetDeviceIds)) {
            throw new \InvalidArgumentException('No target devices found for this deployment specification.');
        }

        $title = $request->title ?: sprintf(
            '%s Deployment to %d devices',
            ucfirst(str_replace('_', ' ', $request->type)),
            count($targetDeviceIds)
        );

        $deployment = Deployment::create([
            'title' => $title,
            'type' => $request->type,
            'status' => $request->autoApprove ? 'queued' : 'draft',
            'target_type' => $request->targetType,
            'wallpaper_id' => $request->wallpaperId,
            'power_profile_id' => $request->powerProfileId,
            'payload' => $request->payload,
            'created_by' => $request->userId,
            'approved_by' => $request->autoApprove ? $request->userId : null,
            'scheduled_at' => now(),
        ]);

        // Bulk insert deployment items
        $itemsData = [];
        $now = now();
        foreach ($targetDeviceIds as $deviceId) {
            $itemsData[] = [
                'deployment_id' => $deployment->id,
                'device_id' => $deviceId,
                'status' => 'pending',
                'attempt_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Chunk insert to handle hundreds/thousands of devices cleanly
        foreach (array_chunk($itemsData, 100) as $chunk) {
            DeploymentItem::insert($chunk);
        }

        $this->auditService->log(
            action: 'deployment.created',
            entityType: 'Deployment',
            entityId: $deployment->id,
            metadata: [
                'type' => $deployment->type,
                'targets_count' => count($targetDeviceIds),
                'auto_approved' => $request->autoApprove,
            ],
            userId: $request->userId
        );

        if ($request->autoApprove) {
            ProcessDeploymentJob::dispatchSync($deployment->id);
            $this->triggerWorkerBackground();
        }

        return $deployment;
    }

    /**
     * Cancels an ongoing or queued deployment.
     */
    public function cancelDeployment(int $deploymentId, ?int $userId = null): Deployment
    {
        $deployment = Deployment::findOrFail($deploymentId);

        if (in_array($deployment->status, ['succeeded', 'failed', 'cancelled'])) {
            return $deployment;
        }

        $deployment->update([
            'status' => 'cancelled',
            'finished_at' => now(),
        ]);

        // Cancel all pending / running items
        $deployment->items()
            ->whereIn('status', ['pending', 'running'])
            ->update([
                'status' => 'cancelled',
                'finished_at' => now(),
                'last_error_message' => 'Deployment dibatalkan oleh administrator.',
            ]);

        $this->auditService->log(
            action: 'deployment.cancelled',
            entityType: 'Deployment',
            entityId: $deployment->id,
            metadata: ['status' => 'cancelled'],
            userId: $userId
        );

        return $deployment;
    }

    /**
     * Spawns a background queue worker process to run jobs without stalling.
     */
    public function triggerWorkerBackground(): void
    {
        if (app()->environment('testing') || config('queue.external_worker', false)) {
            return;
        }

        try {
            $artisan = base_path('artisan');
            if (PHP_OS_FAMILY === 'Windows') {
                $phpBinary = 'C:\\laragon\\bin\\php\\php-8.3.33-Win32-vs16-x64\\php.exe';
                if (!file_exists($phpBinary)) {
                    if (defined('PHP_BINARY') && str_ends_with(strtolower(PHP_BINARY), 'php.exe') && file_exists(PHP_BINARY)) {
                        $phpBinary = PHP_BINARY;
                    } else {
                        $phpBinary = 'php';
                    }
                }
                $cmd = "cmd /c start \"\" /B \"{$phpBinary}\" \"{$artisan}\" queue:work --queue=default --stop-when-empty";
                pclose(popen($cmd, "r"));
            } else {
                $phpBinary = 'php';
                foreach ([PHP_BINDIR . '/php', '/usr/local/bin/php', '/usr/bin/php'] as $candidate) {
                    if (is_executable($candidate)) {
                        $phpBinary = $candidate;
                        break;
                    }
                }
                exec("\"{$phpBinary}\" \"{$artisan}\" queue:work --queue=default --stop-when-empty > /dev/null 2>&1 &");
            }
        } catch (\Throwable $e) {
            // Background process spawn is best-effort
        }
    }

    /**
     * Processes pending queue jobs synchronously up to a timeout.
     */
    public function processPendingQueue(): int
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-time' => 20,
            ]);
        } catch (\Throwable $e) {
            // Ignore error
        }

        return DB::table('jobs')->count();
    }

    /**
     * Retries all failed and offline items for a deployment.
     */
    public function retryFailed(int $deploymentId, ?int $userId = null): int
    {
        $deployment = Deployment::findOrFail($deploymentId);
        $failedItems = $deployment->items()
            ->whereIn('status', ['failed', 'offline', 'cancelled'])
            ->get();

        if ($failedItems->isEmpty()) {
            return 0;
        }

        $deployment->update([
            'status' => 'running',
            'finished_at' => null,
        ]);

        foreach ($failedItems as $item) {
            RetryDeploymentItemJob::dispatch($item->id);
        }

        $this->triggerWorkerBackground();

        $this->auditService->log(
            action: 'deployment.retried',
            entityType: 'Deployment',
            entityId: $deployment->id,
            metadata: ['retried_count' => $failedItems->count()],
            userId: $userId
        );

        return $failedItems->count();
    }

    /**
     * Retries a single failed, offline, or cancelled deployment item.
     */
    public function retrySingleItem(int $deploymentId, int $itemId, ?int $userId = null): bool
    {
        $deployment = Deployment::findOrFail($deploymentId);
        $item = $deployment->items()
            ->where('id', $itemId)
            ->whereIn('status', ['failed', 'offline', 'cancelled'])
            ->first();

        if (!$item) {
            return false;
        }

        $deployment->update([
            'status' => 'running',
            'finished_at' => null,
        ]);

        RetryDeploymentItemJob::dispatch($item->id);
        $this->triggerWorkerBackground();

        $this->auditService->log(
            action: 'deployment.item_retried',
            entityType: 'DeploymentItem',
            entityId: $item->id,
            metadata: [
                'deployment_id' => $deployment->id,
                'device_id' => $item->device_id,
            ],
            userId: $userId
        );

        return true;
    }
}

