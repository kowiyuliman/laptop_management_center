<?php

namespace App\Services;

use App\Integrations\MeshCentral\MeshCentralClientInterface;
use App\Models\Device;
use App\Models\DeviceConfigState;
use Illuminate\Support\Facades\File;

class DeviceComplianceScannerService
{
    public function __construct(
        protected MeshCentralClientInterface $meshClient
    ) {}

    public function scanDevice(Device $device): array
    {
        if (!$device->isOnline()) {
            return [
                'success' => false,
                'message' => "Laptop {$device->hostname} sedang offline.",
            ];
        }

        $scanStartedAt = now();
        $scriptPath = resource_path('scripts/windows/Get-DeviceComplianceState.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';

        $execResult = $this->meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: [],
            timeoutSeconds: 15
        );

        $isSuccessful = $execResult->success
            && !empty($execResult->parsedJson)
            && !empty($execResult->parsedJson['success']);

        if (!$isSuccessful) {
            return [
                'success' => false,
                'message' => $execResult->errorMessage ?: ($execResult->parsedJson['message'] ?? 'Gagal memindai status perangkat.'),
            ];
        }

        $data = $execResult->parsedJson['data'] ?? [];
        $now = now();

        $this->syncPasswordState($device, $data['password'] ?? [], $scanStartedAt, $now);
        $this->syncWallpaperState($device, $data['wallpaper'] ?? [], $scanStartedAt, $now);
        $this->syncPowerScheduleState($device, 'power_schedule_restart', 'restart', $data['restart_schedule'] ?? [], $scanStartedAt, $now);
        $this->syncPowerScheduleState($device, 'power_schedule_shutdown', 'shutdown', $data['shutdown_schedule'] ?? [], $scanStartedAt, $now);
        $this->syncScreenLockState($device, $data['screen_lock'] ?? [], $scanStartedAt, $now);
        $this->syncUsbStorageState($device, $data['usb_storage'] ?? [], $scanStartedAt, $now);

        return [
            'success' => true,
            'message' => "Status konfigurasi {$device->hostname} berhasil diperbarui dari Windows.",
        ];
    }

    protected function isStaleScan(?DeviceConfigState $existing, $scanStartedAt): bool
    {
        return $existing !== null
            && $existing->last_verified_at !== null
            && $existing->last_verified_at->gt($scanStartedAt);
    }

    protected function syncPasswordState(Device $device, array $pwd, $scanStartedAt, $now): void
    {
        if (empty($pwd['configured']) && empty($pwd['cleared'])) {
            return;
        }

        $username = $pwd['username'] ?? 'User';
        $configType = "password_{$username}";
        $existing = DeviceConfigState::where('device_id', $device->id)
            ->where('config_type', $configType)
            ->first();

        if ($this->isStaleScan($existing, $scanStartedAt)) {
            return;
        }

        $action = !empty($pwd['cleared']) ? 'clear' : ($existing?->reported_config['action'] ?? 'set');

        DeviceConfigState::updateOrCreate(
            ['device_id' => $device->id, 'config_type' => $configType],
            [
                'desired_config' => array_merge($existing?->desired_config ?? [], [
                    'username' => $username,
                    'password_never_expires' => (bool)($pwd['never_expires'] ?? false),
                ]),
                'reported_config' => array_merge($existing?->reported_config ?? [], [
                    'action' => $action,
                    'username' => $username,
                    'password_last_set' => $pwd['password_last_set'] ?? null,
                    'scanned_live' => true,
                ]),
                'last_verified_at' => $now,
                'sync_status' => 'in_sync',
            ]
        );
    }

    protected function syncWallpaperState(Device $device, array $wp, $scanStartedAt, $now): void
    {
        $existing = DeviceConfigState::where('device_id', $device->id)
            ->where('config_type', 'wallpaper')
            ->first();

        if ($this->isStaleScan($existing, $scanStartedAt)) {
            return;
        }

        if (!empty($wp['configured'])) {
            $path = $wp['wallpaper_path'] ?? '';
            $name = $existing?->desired_config['name'] ?? ($path ? basename($path) : 'Terpasang (Live)');

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'wallpaper'],
                [
                    'desired_config' => array_merge($existing?->desired_config ?? [], ['name' => $name]),
                    'reported_config' => array_merge($existing?->reported_config ?? [], [
                        'current_wallpaper' => $name,
                        'applied_path' => $path,
                        'scanned_live' => true,
                    ]),
                    'last_verified_at' => $now,
                    'sync_status' => 'in_sync',
                ]
            );
        } elseif ($existing) {
            $existing->update([
                'reported_config' => ['current_wallpaper' => null, 'scanned_live' => true],
                'last_verified_at' => $now,
                'sync_status' => 'mismatch',
            ]);
        }
    }

    protected function syncPowerScheduleState(Device $device, string $configType, string $action, array $sched, $scanStartedAt, $now): void
    {
        $existing = DeviceConfigState::where('device_id', $device->id)
            ->where('config_type', $configType)
            ->first();

        if ($this->isStaleScan($existing, $scanStartedAt)) {
            return;
        }

        if (!empty($sched['active'])) {
            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => $configType],
                [
                    'desired_config' => [
                        'action' => $action,
                        'mode' => 'schedule',
                        'task_active' => true,
                        'scheduled_time' => $sched['scheduled_time'] ?? '22:00',
                        'scheduled_days' => $sched['scheduled_days'] ?? 'daily',
                    ],
                    'reported_config' => array_merge($sched, ['scanned_live' => true]),
                    'last_verified_at' => $now,
                    'sync_status' => 'in_sync',
                ]
            );
        } elseif ($existing) {
            $existing->update([
                'desired_config' => [
                    'action' => $action,
                    'mode' => 'cancel_schedule',
                    'task_active' => false,
                ],
                'reported_config' => ['task_active' => false, 'scanned_live' => true],
                'last_verified_at' => $now,
                'sync_status' => 'in_sync',
            ]);
        }
    }

    protected function syncScreenLockState(Device $device, array $lock, $scanStartedAt, $now): void
    {
        $existing = DeviceConfigState::where('device_id', $device->id)
            ->where('config_type', 'screen_lock')
            ->first();

        if ($this->isStaleScan($existing, $scanStartedAt)) {
            return;
        }

        if (!empty($lock['active'])) {
            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'screen_lock'],
                [
                    'desired_config' => [
                        'action' => 'set',
                        'timeout_minutes' => $lock['timeout_minutes'] ?? 5,
                    ],
                    'reported_config' => array_merge($lock, ['scanned_live' => true]),
                    'last_verified_at' => $now,
                    'sync_status' => 'in_sync',
                ]
            );
        } elseif ($existing) {
            $existing->update([
                'desired_config' => ['action' => 'disable', 'timeout_minutes' => 0],
                'reported_config' => ['active' => false, 'scanned_live' => true],
                'last_verified_at' => $now,
                'sync_status' => 'in_sync',
            ]);
        }
    }

    protected function syncUsbStorageState(Device $device, array $usb, $scanStartedAt, $now): void
    {
        $isBlocked = !empty($usb['blocked']);
        $existing = DeviceConfigState::where('device_id', $device->id)
            ->where('config_type', 'usb_storage')
            ->first();

        if ($this->isStaleScan($existing, $scanStartedAt)) {
            return;
        }

        if ($isBlocked || $existing || isset($usb['usbstor_start'])) {
            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => 'usb_storage'],
                [
                    'desired_config' => ['action' => $isBlocked ? 'block' : 'unblock'],
                    'reported_config' => array_merge($usb, ['scanned_live' => true]),
                    'last_verified_at' => $now,
                    'sync_status' => 'in_sync',
                ]
            );
        }
    }
}
