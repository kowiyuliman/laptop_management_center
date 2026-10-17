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

        $stats = [
            'total_devices' => $totalDevices,
            'blocked_count' => DeviceConfigState::where('config_type', 'usb_storage')
                ->where('desired_config->action', 'block')
                ->count(),
            'unblocked_count' => DeviceConfigState::where('config_type', 'usb_storage')
                ->where('desired_config->action', 'unblock')
                ->count(),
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
        $request->validate([
            'action' => ['required', 'in:block,unblock'],
            'target_type' => ['required', 'in:all,room,group,devices'],
            'target_room_number' => ['nullable', 'required_if:target_type,room'],
            'target_group_ids' => ['nullable', 'array', 'required_if:target_type,group'],
            'target_device_ids' => ['nullable', 'array', 'required_if:target_type,devices', 'min:1'],
        ]);

        $action = $request->input('action', 'block');

        if ($action === 'block') {
            $actionTitle = 'Blokir Penyimpanan USB (HDD/Flashdisk Mati, Mouse Tetap Aktif)';
            $flashMsg = 'Kebijakan pemblokiran penyimpanan USB berhasil dijadwalkan ke antrean deployment.';
        } else {
            $actionTitle = 'Buka Blokir Penyimpanan USB (Kembali ke Setelan Normal)';
            $flashMsg = 'Pembukaan blokir penyimpanan USB berhasil dijadwalkan ke antrean deployment.';
        }

        $roomTitle = '';
        if ($request->input('target_type') === 'room') {
            $roomNum = $request->input('target_room_number');
            $roomTitle = " (Ruangan {$roomNum})";
        }

        $title = "{$actionTitle}{$roomTitle}";

        $payload = [
            'action' => $action,
            'mouse_keyboard_allowed' => true,
        ];

        $deployReq = new DeploymentRequest(
            type: 'usb_storage',
            title: $title,
            targetType: $request->input('target_type'),
            targetRoomNumber: $request->filled('target_room_number') ? (string)$request->input('target_room_number') : null,
            targetGroupIds: $request->input('target_group_ids', []),
            targetDeviceIds: $request->input('target_device_ids', []),
            payload: $payload,
            userId: auth()->id(),
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($deployReq);

        return redirect()->route('deployments.show', $deployment->id)->with('success', $flashMsg);
    }
}

