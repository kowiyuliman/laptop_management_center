<?php

namespace App\Http\Controllers;

use App\DTOs\DeploymentRequest;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceConfigState;
use App\Models\DeviceGroup;
use App\Services\DeploymentService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PowerActionController extends Controller
{
    public function index()
    {
        $recentDeployments = Deployment::where('type', 'power_action')
            ->with(['creator', 'items.device'])
            ->withCount([
                'items as total_items',
                'items as succeeded_items' => fn($q) => $q->where('status', 'succeeded'),
                'items as failed_items' => fn($q) => $q->whereIn('status', ['failed', 'offline']),
            ])
            ->orderBy('id', 'desc')
            ->paginate(10);

        $groups = DeviceGroup::withCount('devices')->get();
        $devices = Device::with(['powerActionState', 'powerRestartScheduleState', 'powerShutdownScheduleState'])
            ->orderBy('hostname')
            ->get(['id', 'hostname', 'ip_address', 'connection_status', 'mesh_device_id']);
        $totalDevices = Device::count();

        // Calculate active rooms from DHCP IP subnet 192.168.[room].x
        $rooms = Device::whereNotNull('ip_address')
            ->get()
            ->groupBy(fn($d) => $d->room_number)
            ->filter(fn($group, $key) => !empty($key))
            ->map(function ($group, $key) {
                return [
                    'number' => $key,
                    'name' => "Ruangan {$key}",
                    'count' => $group->count(),
                    'online_count' => $group->where('connection_status', 'online')->count(),
                ];
            })
            ->sortBy('number', SORT_NATURAL)
            ->values();

        $scheduledCount = DeviceConfigState::whereIn('config_type', ['power_schedule_restart', 'power_schedule_shutdown', 'power_action'])
            ->whereIn('device_id', Device::select('id'))
            ->where('desired_config->mode', 'schedule')
            ->distinct('device_id')
            ->count('device_id');

        $stats = [
            'total_devices' => $totalDevices,
            'online_count' => Device::where('connection_status', 'online')->count(),
            'offline_count' => Device::where('connection_status', 'offline')->count(),
            'scheduled_count' => $scheduledCount,
        ];

        return Inertia::render('PowerActions/Index', [
            'recentDeployments' => $recentDeployments,
            'groups' => $groups,
            'devices' => $devices,
            'totalDevices' => $totalDevices,
            'rooms' => $rooms,
            'stats' => $stats,
        ]);
    }

    public function deploy(Request $request, DeploymentService $deploymentService)
    {
        // Support both target_group_ids array and single target_group_id
        if ($request->filled('target_group_id')) {
            $groupIds = (array)$request->input('target_group_ids', []);
            $groupIds[] = $request->input('target_group_id');
            $request->merge(['target_group_ids' => array_values(array_unique($groupIds))]);
        }

        // Support both target_device_ids array and single target_device_id
        if ($request->filled('target_device_id')) {
            $deviceIds = (array)$request->input('target_device_ids', []);
            $deviceIds[] = $request->input('target_device_id');
            $request->merge(['target_device_ids' => array_values(array_unique($deviceIds))]);
        }

        $request->validate([
            'action' => ['required', 'in:shutdown,restart,cancel_schedule'],
            'mode' => ['required', 'in:immediate,schedule,cancel_schedule'],
            'countdown_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'message' => ['nullable', 'string', 'max:500'],
            'scheduled_time' => ['nullable', 'string'],
            'scheduled_days' => ['nullable', 'in:daily,weekdays'],
            'force' => ['nullable', 'boolean'],
            'cancel_target' => ['nullable', 'in:all,restart,shutdown'],
            'target_type' => ['required', 'in:all,room,group,devices'],
            'target_room_number' => ['nullable', 'required_if:target_type,room'],
            'target_group_ids' => ['nullable', 'array'],
            'target_device_ids' => ['nullable', 'array'],
        ]);

        // Validation for group target
        if ($request->input('target_type') === 'group') {
            $targetGroupIds = array_filter((array)$request->input('target_group_ids', []));
            if (empty($targetGroupIds)) {
                $firstGroup = DeviceGroup::first();
                if ($firstGroup) {
                    $targetGroupIds = [$firstGroup->id];
                } else {
                    return back()->withErrors(['target_group_ids' => 'Silakan pilih minimal satu grup sasaran.']);
                }
            }
        } else {
            $targetGroupIds = (array)$request->input('target_group_ids', []);
        }

        // Validation for devices target
        if ($request->input('target_type') === 'devices') {
            $targetDeviceIds = array_filter((array)$request->input('target_device_ids', []));
            if (empty($targetDeviceIds)) {
                return back()->withErrors(['target_device_ids' => 'Silakan pilih minimal satu perangkat laptop.']);
            }
        } else {
            $targetDeviceIds = (array)$request->input('target_device_ids', []);
        }

        $action = $request->input('action', 'shutdown');
        $mode = $request->input('mode', 'immediate');
        $countdown = (int)$request->input('countdown_seconds', 60);
        $force = (bool)$request->input('force', true);
        $time = $request->input('scheduled_time', '22:00');
        $days = $request->input('scheduled_days', 'daily');
        $cancelTarget = $request->input('cancel_target', 'all');

        $actionName = $action === 'restart' ? 'Restart' : 'Shutdown';

        // Default IT notification message
        $defaultMsg = "PEMBERITAHUAN IT: Laptop ini dijadwalkan akan {$actionName} otomatis dalam {$countdown} detik. Harap segera simpan (save) seluruh pekerjaan Anda.";
        $message = trim((string)$request->input('message')) ?: $defaultMsg;

        if ($action === 'cancel_schedule' || $mode === 'cancel_schedule') {
            $cancelLabel = match ($cancelTarget) {
                'restart' => 'Jadwal Restart',
                'shutdown' => 'Jadwal Shutdown',
                default => 'Semua Jadwal & Proses Daya',
            };
            $titleAction = "Batalkan {$cancelLabel} Otomatis";
            $flashMsg = "Pembatalan {$cancelLabel} berhasil dimasukkan ke antrean deployment.";
        } elseif ($mode === 'schedule') {
            $daysText = $days === 'weekdays' ? 'Hari Kerja (Senin-Jumat)' : 'Setiap Hari';
            $titleAction = "Jadwal Rutin {$actionName} Otomatis pk {$time} ({$daysText})";
            $flashMsg = "Pendaftaran jadwal rutin {$actionName} pk {$time} berhasil dijadwalkan ke antrean.";
        } else {
            $titleAction = "{$actionName} Masal Segera (Toleransi {$countdown}s, Force: " . ($force ? 'Aktif' : 'Nonaktif') . ')';
            $flashMsg = "Perintah {$actionName} masal segera berhasil dijadwalkan ke antrean.";
        }

        $scopeTitle = '';
        if ($request->input('target_type') === 'all') {
            $scopeTitle = ' (Semua Laptop)';
        } elseif ($request->input('target_type') === 'room') {
            $roomNum = $request->input('target_room_number');
            $scopeTitle = " (Ruangan {$roomNum})";
        } elseif ($request->input('target_type') === 'group') {
            $groupNames = DeviceGroup::whereIn('id', $targetGroupIds)->pluck('name')->toArray();
            if (!empty($groupNames)) {
                $scopeTitle = " (Grup " . implode(', ', $groupNames) . ")";
            }
        } elseif ($request->input('target_type') === 'devices') {
            $scopeTitle = " (" . count($targetDeviceIds) . " Laptop Terpilih)";
        }

        $title = "{$titleAction}{$scopeTitle}";

        $payload = [
            'action' => $action,
            'mode' => $mode,
            'countdown_seconds' => $countdown,
            'message' => $message,
            'scheduled_time' => $time,
            'scheduled_days' => $days,
            'force' => $force,
            'cancel_target' => $cancelTarget,
        ];

        $deployReq = new DeploymentRequest(
            type: 'power_action',
            title: $title,
            targetType: $request->input('target_type'),
            targetRoomNumber: $request->filled('target_room_number') ? (string)$request->input('target_room_number') : null,
            targetGroupIds: $targetGroupIds,
            targetDeviceIds: $targetDeviceIds,
            payload: $payload,
            userId: auth()->id(),
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($deployReq);

        return redirect()->route('deployments.show', $deployment->id)->with('success', $flashMsg);
    }
}

