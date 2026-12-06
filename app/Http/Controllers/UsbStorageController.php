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

class UsbStorageController extends Controller
{
    public function index()
    {
        $recentDeployments = Deployment::where('type', 'usb_storage')
            ->with(['creator', 'items.device'])
            ->withCount([
                'items as total_items',
                'items as succeeded_items' => fn($q) => $q->where('status', 'succeeded'),
                'items as failed_items' => fn($q) => $q->whereIn('status', ['failed', 'offline']),
            ])
            ->orderBy('id', 'desc')
            ->paginate(10);

        $groups = DeviceGroup::withCount('devices')->get();
        $devices = Device::with('usbStorageState')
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

        $blockedCount = DeviceConfigState::where('config_type', 'usb_storage')
            ->whereIn('device_id', Device::select('id'))
            ->where('desired_config->action', 'block')
            ->count();

        $stats = [
            'total_devices' => $totalDevices,
            'blocked_count' => $blockedCount,
            'unblocked_count' => max(0, $totalDevices - $blockedCount),
        ];

        return Inertia::render('UsbStorage/Index', [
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
            'action' => ['required', 'in:block,unblock'],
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

        $action = $request->input('action', 'block');

        if ($action === 'block') {
            $actionTitle = 'Blokir Penyimpanan USB (HDD/Flashdisk Mati, Mouse Tetap Aktif)';
            $flashMsg = 'Kebijakan pemblokiran penyimpanan USB berhasil dijadwalkan ke antrean deployment.';
        } else {
            $actionTitle = 'Buka Blokir Penyimpanan USB (Kembali ke Setelan Normal)';
            $flashMsg = 'Pembukaan blokir penyimpanan USB berhasil dijadwalkan ke antrean deployment.';
        }

        $scopeTitle = '';
        if ($request->input('target_type') === 'room') {
            $roomNum = $request->input('target_room_number');
            $scopeTitle = " (Ruangan {$roomNum})";
        } elseif ($request->input('target_type') === 'group') {
            $groupNames = DeviceGroup::whereIn('id', $targetGroupIds)->pluck('name')->toArray();
            if (!empty($groupNames)) {
                $scopeTitle = " (Grup " . implode(', ', $groupNames) . ")";
            }
        }

        $title = "{$actionTitle}{$scopeTitle}";

        $payload = [
            'action' => $action,
            'mouse_keyboard_allowed' => true,
        ];

        $deployReq = new DeploymentRequest(
            type: 'usb_storage',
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

