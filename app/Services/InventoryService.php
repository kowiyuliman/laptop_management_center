<?php

namespace App\Services;

use App\Integrations\MeshCentral\InventoryMapper;
use App\Integrations\MeshCentral\MeshCentralClientInterface;
use App\Models\Device;
use App\Models\DeviceConfigState;
use App\Models\DeviceGroup;
use App\Models\IntegrationSyncRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    public function __construct(
        protected MeshCentralClientInterface $meshClient,
        protected AuditService $auditService
    ) {}

    /**
     * Executes inventory synchronization from MeshCentral.
     */
    public function syncInventory(?int $userId = null): IntegrationSyncRun
    {
        $syncRun = IntegrationSyncRun::create([
            'integration' => 'meshcentral',
            'status' => 'running',
            'started_at' => now(),
            'records_processed' => 0,
        ]);

        try {
            DB::beginTransaction();

            // 1. Sync Groups
            $rawGroups = $this->meshClient->listDeviceGroups();
            $groupIdMap = []; // mesh_group_id => internal id

            foreach ($rawGroups as $rawGrp) {
                $mappedGrp = InventoryMapper::mapGroup($rawGrp);
                if (empty($mappedGrp['mesh_group_id'])) {
                    continue;
                }

                $group = DeviceGroup::updateOrCreate(
                    ['mesh_group_id' => $mappedGrp['mesh_group_id']],
                    [
                        'name' => $mappedGrp['name'],
                        'description' => $mappedGrp['description'],
                        'source' => 'meshcentral',
                    ]
                );
                $groupIdMap[$mappedGrp['mesh_group_id']] = $group->id;
            }

            // 2. Sync Devices
            $rawDevices = $this->meshClient->listDevices();
            $processedCount = 0;

            foreach ($rawDevices as $rawDev) {
                $mappedDev = InventoryMapper::mapDevice($rawDev);
                if (empty($mappedDev['mesh_device_id'])) {
                    continue;
                }

                $device = Device::updateOrCreate(
                    ['mesh_device_id' => $mappedDev['mesh_device_id']],
                    $mappedDev
                );

                // Attach group if mapping exists
                if (!empty($mappedDev['mesh_group_id']) && isset($groupIdMap[$mappedDev['mesh_group_id']])) {
                    $device->groups()->syncWithoutDetaching([$groupIdMap[$mappedDev['mesh_group_id']]]);
                }

                // Ensure initial config state exists
                DeviceConfigState::firstOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'wallpaper'],
                    [
                        'desired_config' => null,
                        'reported_config' => null,
                        'sync_status' => 'pending_sync',
                    ]
                );

                DeviceConfigState::firstOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'power_profile'],
                    [
                        'desired_config' => null,
                        'reported_config' => null,
                        'sync_status' => 'pending_sync',
                    ]
                );

                $processedCount++;
            }

            DB::commit();

            $syncRun->update([
                'status' => 'succeeded',
                'finished_at' => now(),
                'records_processed' => $processedCount,
            ]);

            $this->auditService->log(
                action: 'inventory.sync_completed',
                entityType: 'IntegrationSyncRun',
                entityId: $syncRun->id,
                metadata: [
                    'records_processed' => $processedCount,
                    'groups_count' => count($groupIdMap),
                ],
                userId: $userId
            );

            return $syncRun;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Inventory sync failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            $syncRun->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_summary' => substr($e->getMessage(), 0, 1000),
            ]);

            $this->auditService->log(
                action: 'inventory.sync_failed',
                entityType: 'IntegrationSyncRun',
                entityId: $syncRun->id,
                metadata: ['error' => $e->getMessage()],
                userId: $userId
            );

            return $syncRun;
        }
    }
}

