<?php

namespace App\Http\Controllers;

use App\Jobs\ScanDeviceComplianceJob;
use App\Models\AuditLog;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceConfigState;
use App\Models\DeviceGroup;
use App\Models\IntegrationSyncRun;
use App\Models\PowerProfile;
use App\Models\Wallpaper;
use App\Services\DeviceComplianceScannerService;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $totalDevices = Device::count();
        $onlineDevices = Device::where('connection_status', 'online')->count();
        $offlineDevices = Device::where('connection_status', 'offline')->count();

        $onlinePercentage = $totalDevices > 0 ? round(($onlineDevices / $totalDevices) * 100, 1) : 0;

        $lastSync = IntegrationSyncRun::orderBy('id', 'desc')->first();

        $deployments = Deployment::with(['wallpaper', 'powerProfile', 'creator'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $totalDeployments = Deployment::count();
        $activeDeployments = Deployment::whereIn('status', ['queued', 'running'])->count();
        $succeededDeployments = Deployment::where('status', 'succeeded')->count();
        $failedDeployments = Deployment::whereIn('status', ['failed', 'partial'])->count();

        $recentAudits = AuditLog::with('user')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        $wallpapersCount = Wallpaper::count();
        $profilesCount = PowerProfile::count();
        $groupsCount = DeviceGroup::count();

        $deviceGroups = DeviceGroup::withCount('devices')
            ->orderBy('name', 'asc')
            ->get(['id', 'name'])
            ->map(fn(DeviceGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'devices_count' => $group->devices_count,
            ])
            ->values();

        $allDevices = Device::with(['configStates', 'groups:id,name'])
            ->orderBy('hostname', 'asc')
            ->get(['id', 'hostname', 'ip_address', 'connection_status', 'last_seen_at']);

        $deviceComplianceMatrix = $allDevices->map(fn(Device $device) => $this->mapDeviceCompliance($device))->values();

        $complianceSummary = [
            'password_configured' => $deviceComplianceMatrix->where('password.status', 'configured')->count(),
            'wallpaper_configured' => $deviceComplianceMatrix->where('wallpaper.status', 'configured')->count(),
            'restart_scheduled' => $deviceComplianceMatrix->where('restart_schedule.status', 'active')->count(),
            'shutdown_scheduled' => $deviceComplianceMatrix->where('shutdown_schedule.status', 'active')->count(),
            'screen_lock_active' => $deviceComplianceMatrix->where('screen_lock.status', 'active')->count(),
            'usb_blocked' => $deviceComplianceMatrix->where('usb_storage.status', 'blocked')->count(),
        ];

        $complianceTrend = $this->buildComplianceTrend($allDevices, $complianceSummary);
        $complianceScanPendingCount = \Illuminate\Support\Facades\DB::table('jobs')
            ->where('queue', 'compliance')
            ->count();

        return \Inertia\Inertia::render('Dashboard/Index', [
            'totalDevices' => $totalDevices,
            'onlineDevices' => $onlineDevices,
            'offlineDevices' => $offlineDevices,
            'onlinePercentage' => $onlinePercentage,
            'lastSync' => $lastSync,
            'deployments' => $deployments,
            'totalDeployments' => $totalDeployments,
            'activeDeployments' => $activeDeployments,
            'succeededDeployments' => $succeededDeployments,
            'failedDeployments' => $failedDeployments,
            'recentAudits' => $recentAudits,
            'wallpapersCount' => $wallpapersCount,
            'profilesCount' => $profilesCount,
            'groupsCount' => $groupsCount,
            'deviceGroups' => $deviceGroups,
            'deviceComplianceMatrix' => $deviceComplianceMatrix,
            'complianceSummary' => $complianceSummary,
            'complianceTrend' => $complianceTrend,
            'complianceScanPendingCount' => $complianceScanPendingCount,
        ]);
    }

    protected function buildComplianceTrend(Collection $devices, array $currentSummary): array
    {
        $monthsId = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $labels = [];
        $seriesData = [
            'password' => [],
            'wallpaper' => [],
            'screen_lock' => [],
            'usb_storage' => [],
            'restart' => [],
            'shutdown' => [],
        ];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo);
            $labels[] = $date->format('d') . ' ' . ($monthsId[(int)$date->format('n')] ?? $date->format('M'));

            if ($daysAgo === 0) {
                $seriesData['password'][] = $currentSummary['password_configured'] ?? 0;
                $seriesData['wallpaper'][] = $currentSummary['wallpaper_configured'] ?? 0;
                $seriesData['screen_lock'][] = $currentSummary['screen_lock_active'] ?? 0;
                $seriesData['usb_storage'][] = $currentSummary['usb_blocked'] ?? 0;
                $seriesData['restart'][] = $currentSummary['restart_scheduled'] ?? 0;
                $seriesData['shutdown'][] = $currentSummary['shutdown_scheduled'] ?? 0;
                continue;
            }

            $cutoff = $date->copy()->endOfDay();
            $counts = [
                'password' => 0,
                'wallpaper' => 0,
                'screen_lock' => 0,
                'usb_storage' => 0,
                'restart' => 0,
                'shutdown' => 0,
            ];

            foreach ($devices as $device) {
                $statesUpToDay = $device->configStates->filter(function (DeviceConfigState $s) use ($cutoff) {
                    $ts = $s->last_verified_at ?? $s->updated_at ?? $s->created_at;
                    return $ts && $ts->lte($cutoff);
                });

                $keyed = $statesUpToDay->keyBy('config_type');
                $legacyPower = $keyed->get('power_action');

                if ($this->resolvePasswordState($statesUpToDay)['status'] === 'configured') $counts['password']++;
                if ($this->resolveWallpaperState($keyed->get('wallpaper'))['status'] === 'configured') $counts['wallpaper']++;
                if ($this->resolveScreenLockState($keyed->get('screen_lock'))['status'] === 'active') $counts['screen_lock']++;
                if ($this->resolveUsbStorageState($keyed->get('usb_storage'))['status'] === 'blocked') $counts['usb_storage']++;
                if ($this->resolvePowerScheduleState($keyed->get('power_schedule_restart'), $legacyPower, 'restart')['status'] === 'active') $counts['restart']++;
                if ($this->resolvePowerScheduleState($keyed->get('power_schedule_shutdown'), $legacyPower, 'shutdown')['status'] === 'active') $counts['shutdown']++;
            }

            foreach ($counts as $k => $v) {
                $seriesData[$k][] = $v;
            }
        }

        return [
            'labels' => $labels,
            'series' => [
                ['key' => 'password', 'name' => 'Sandi', 'color' => '#2dd4bf', 'data' => $seriesData['password']],
                ['key' => 'wallpaper', 'name' => 'Wallpaper', 'color' => '#2563eb', 'data' => $seriesData['wallpaper']],
                ['key' => 'screen_lock', 'name' => 'Auto Lock', 'color' => '#d97706', 'data' => $seriesData['screen_lock']],
                ['key' => 'usb_storage', 'name' => 'Block USB', 'color' => '#059669', 'data' => $seriesData['usb_storage']],
                ['key' => 'restart', 'name' => 'Restart', 'color' => '#7c3aed', 'data' => $seriesData['restart']],
                ['key' => 'shutdown', 'name' => 'Shutdown', 'color' => '#1e293b', 'data' => $seriesData['shutdown']],
            ],
        ];
    }

    protected function mapDeviceCompliance(Device $device): array
    {
        $states = $device->configStates->keyBy('config_type');
        $legacyPower = $states->get('power_action');

        return [
            'id' => $device->id,
            'hostname' => $device->hostname,
            'ip_address' => $device->ip_address,
            'room_number' => $device->room_number,
            'room_name' => $device->room_name,
            'connection_status' => $device->connection_status,
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            'groups' => $device->groups->pluck('name')->values()->all(),
            'group_ids' => $device->groups->pluck('id')->values()->all(),
            'password' => $this->resolvePasswordState($device->configStates),
            'wallpaper' => $this->resolveWallpaperState($states->get('wallpaper')),
            'restart_schedule' => $this->resolvePowerScheduleState($states->get('power_schedule_restart'), $legacyPower, 'restart'),
            'shutdown_schedule' => $this->resolvePowerScheduleState($states->get('power_schedule_shutdown'), $legacyPower, 'shutdown'),
            'screen_lock' => $this->resolveScreenLockState($states->get('screen_lock')),
            'usb_storage' => $this->resolveUsbStorageState($states->get('usb_storage')),
        ];
    }

    protected function resolvePasswordState(Collection $configStates): array
    {
        $passwordStates = $configStates
            ->filter(fn(DeviceConfigState $s) => str_starts_with($s->config_type, 'password_'))
            ->sortByDesc('last_verified_at');

        $state = $passwordStates->firstWhere('config_type', 'password_User') ?? $passwordStates->first();

        if (!$state) {
            return ['status' => 'none', 'label' => 'Belum', 'detail' => null];
        }

        if ($state->sync_status !== 'in_sync') {
            return ['status' => 'failed', 'label' => 'Gagal', 'detail' => $state->desired_config['username'] ?? null];
        }

        $action = $state->reported_config['action'] ?? 'set';
        $username = $state->desired_config['username'] ?? ($state->reported_config['username'] ?? 'User');

        if ($action === 'clear') {
            return ['status' => 'cleared', 'label' => 'Tanpa Sandi', 'detail' => $username];
        }

        $label = $action === 'reset_default' ? 'Default' : 'Terpasang';
        $maxAge = $state->reported_config['max_password_age_days'] ?? null;
        $detail = $maxAge !== null
            ? ($maxAge === 0 ? "{$username} · Permanen" : "{$username} · {$maxAge}h")
            : $username;

        return ['status' => 'configured', 'label' => $label, 'detail' => $detail];
    }

    protected function resolveWallpaperState(?DeviceConfigState $state): array
    {
        if (!$state) {
            return ['status' => 'none', 'label' => 'Belum', 'detail' => null];
        }

        if ($state->sync_status !== 'in_sync') {
            if (!empty($state->reported_config['removed_on_target'])) {
                return [
                    'status' => 'removed',
                    'label' => 'Nonaktif',
                    'detail' => $state->desired_config['name'] ?? null,
                ];
            }

            return ['status' => 'failed', 'label' => 'Gagal', 'detail' => $state->desired_config['name'] ?? null];
        }

        return [
            'status' => 'configured',
            'label' => 'Terpasang',
            'detail' => $state->desired_config['name'] ?? ($state->reported_config['current_wallpaper'] ?? null),
        ];
    }

    protected function resolvePowerScheduleState(?DeviceConfigState $scheduleState, ?DeviceConfigState $legacyState, string $expectedAction): array
    {
        $state = $scheduleState;

        // Backward-compatibility: fallback to legacy power_action if it holds a schedule for this action
        if (
            !$state
            && $legacyState
            && ($legacyState->desired_config['mode'] ?? null) === 'schedule'
            && ($legacyState->desired_config['action'] ?? null) === $expectedAction
        ) {
            $state = $legacyState;
        }

        if (!$state) {
            return ['status' => 'none', 'label' => 'Belum', 'detail' => null];
        }

        if ($state->sync_status !== 'in_sync') {
            return ['status' => 'failed', 'label' => 'Gagal', 'detail' => null];
        }

        $mode = $state->desired_config['mode'] ?? null;
        if ($mode !== 'schedule') {
            return ['status' => 'cancelled', 'label' => 'Nonaktif', 'detail' => null];
        }

        $time = $state->desired_config['scheduled_time'] ?? '22:00';
        $days = ($state->desired_config['scheduled_days'] ?? 'daily') === 'weekdays' ? 'Sen-Jum' : 'Harian';

        return [
            'status' => 'active',
            'label' => "pk {$time}",
            'detail' => $days,
        ];
    }

    protected function resolveScreenLockState(?DeviceConfigState $state): array
    {
        if (!$state) {
            return ['status' => 'none', 'label' => 'Belum', 'detail' => null];
        }

        if ($state->sync_status !== 'in_sync') {
            return ['status' => 'failed', 'label' => 'Gagal', 'detail' => null];
        }

        $action = $state->desired_config['action'] ?? 'set';
        if ($action === 'disable') {
            return ['status' => 'disabled', 'label' => 'Nonaktif', 'detail' => null];
        }

        $mins = $state->desired_config['timeout_minutes'] ?? null;

        return [
            'status' => 'active',
            'label' => $mins ? "Aktif ({$mins}m)" : 'Aktif',
            'detail' => null,
        ];
    }

    protected function resolveUsbStorageState(?DeviceConfigState $state): array
    {
        if (!$state) {
            return ['status' => 'none', 'label' => 'Belum', 'detail' => null];
        }

        if ($state->sync_status !== 'in_sync') {
            return ['status' => 'failed', 'label' => 'Gagal', 'detail' => null];
        }

        $action = $state->desired_config['action'] ?? 'block';
        if ($action === 'unblock') {
            return ['status' => 'unblocked', 'label' => 'Terbuka', 'detail' => null];
        }

        return ['status' => 'blocked', 'label' => 'Terblokir', 'detail' => null];
    }

    public function triggerSync(InventoryService $inventoryService)
    {
        $run = $inventoryService->syncInventory(auth()->id());

        if ($run->status === 'succeeded') {
            $msg = "Sinkronisasi inventaris berhasil! {$run->records_processed} laptop aktif diperbarui sesuai MeshCentral.";
            $pruned = $run->metadata['pruned_count'] ?? 0;
            if ($pruned > 0) {
                $msg .= " ({$pruned} laptop yang sudah dihapus dari MeshCentral berhasil dibersihkan).";
            }
            return back()->with('success', $msg);
        }

        return back()->with('error', "Sinkronisasi inventaris gagal: {$run->error_summary}");
    }

    public function scanDeviceCompliance(Device $device, DeviceComplianceScannerService $scanner)
    {
        $result = $scanner->scanDevice($device);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function scanAllCompliance()
    {
        $alreadyQueued = \Illuminate\Support\Facades\DB::table('jobs')
            ->where('queue', 'compliance')
            ->count();

        if ($alreadyQueued > 0) {
            return back()->with('error', "Masih ada {$alreadyQueued} proses Scan Live yang sedang berjalan di antrean background. Mohon tunggu hingga selesai.");
        }

        $onlineDevices = Device::where('connection_status', 'online')->get(['id', 'hostname']);

        if ($onlineDevices->isEmpty()) {
            return back()->with('error', 'Tidak ada laptop yang sedang online untuk di-scan.');
        }

        foreach ($onlineDevices as $dev) {
            ScanDeviceComplianceJob::dispatch($dev->id);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'compliance.scan_all',
            'entity_type' => 'Device',
            'metadata' => ['online_count' => $onlineDevices->count()],
        ]);

        return back()->with('success', "Audit konfigurasi live untuk {$onlineDevices->count()} laptop online telah dimasukkan ke antrean. Silakan refresh beberapa detik lagi.");
    }

    public function stopComplianceScan()
    {
        $deleted = \Illuminate\Support\Facades\DB::table('jobs')
            ->where('queue', 'compliance')
            ->delete();

        return back()->with('success', "Antrean Scan Live berhasil dihentikan ({$deleted} tugas scan dibersihkan).");
    }
}

