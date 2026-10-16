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
            return DB::table('device_group_members')
                ->whereIn('device_group_id', $request->targetGroupIds)
                ->pluck('device_id')
                ->unique()
                ->toArray();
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
            ProcessDeploymentJob::dispatch($deployment->id);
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
        if (app()->environment('testing')) {
            return;
        }

        try {
            $artisan = base_path('artisan');
            $phpBinary = defined('PHP_BINARY') && file_exists(PHP_BINARY) ? PHP_BINARY : 'C:\\laragon\\bin\\php\\php-8.3.33-Win32-vs16-x64\\php.exe';
            if (PHP_OS_FAMILY === 'Windows') {
                pclose(popen("start /B \"\" \"{$phpBinary}\" \"{$artisan}\" queue:work --stop-when-empty", "r"));
            } else {
                exec("\"{$phpBinary}\" \"{$artisan}\" queue:work --stop-when-empty > /dev/null 2>&1 &");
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

        $deployment->update(['status' => 'running']);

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
}

