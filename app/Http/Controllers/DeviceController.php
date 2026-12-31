<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $query = Device::with(['groups', 'wallpaperState', 'powerState']);

        $driver = DB::connection()->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('hostname', $likeOp, "%{$search}%")
                  ->orWhere('ip_address', $likeOp, "%{$search}%")
                  ->orWhere('mac_address', $likeOp, "%{$search}%")
                  ->orWhere('mesh_device_id', $likeOp, "%{$search}%");
            });
        }

        // Room Filter (based on 3rd octet of 192.168.x.x DHCP setup)
        if ($room = $request->input('room')) {
            if ($room === 'other') {
                $query->where(function ($q) {
                    $q->whereNull('ip_address')
                      ->orWhere('ip_address', 'not like', '192.168.%');
                });
            } else {
                $query->inRoom($room);
            }
        }

        // Specific IP Filter
        if ($ip = $request->input('ip')) {
            $query->where('ip_address', $likeOp, "%{$ip}%");
        }

        // Specific MAC Address Filter
        if ($mac = $request->input('mac')) {
            $query->where('mac_address', $likeOp, "%{$mac}%");
        }

        // Connection Status Filter
        if ($status = $request->input('status')) {
            if (in_array($status, ['online', 'offline'])) {
                $query->where('connection_status', $status);
            }
        }

        // Group Filter
        if ($groupId = $request->input('group_id')) {
            $query->whereHas('groups', function ($q) use ($groupId) {
                $q->where('device_groups.id', $groupId);
            });
        }

        // Sort by IP or hostname
        $sort = $request->input('sort', 'hostname');
        if ($sort === 'ip') {
            if ($driver === 'pgsql') {
                $query->orderByRaw("CASE WHEN ip_address ~ '^[0-9]+\\.[0-9]+\\.[0-9]+\\.[0-9]+$' THEN CAST(ip_address AS inet) ELSE NULL END ASC NULLS LAST");
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $query->orderByRaw('INET_ATON(ip_address) ASC');
            } else {
                $query->orderBy('ip_address', 'asc');
            }
        } elseif ($sort === 'last_seen') {
            $query->orderBy('last_seen_at', 'desc');
        } else {
            $query->orderBy('hostname', 'asc');
        }

        $devices = $query->paginate(20)->withQueryString();
        $groups = DeviceGroup::all();

        // Extract available rooms dynamically with counts
        $availableRooms = Device::whereNotNull('ip_address')
            ->where('ip_address', 'like', '192.168.%')
            ->get(['id', 'ip_address', 'connection_status'])
            ->groupBy(function ($dev) {
                return $dev->room_number;
            })
            ->filter(fn($items, $key) => !empty($key))
            ->sortBy(fn($items, $key) => (int)$key)
            ->map(fn($items, $key) => [
                'number' => $key,
                'name' => "Ruangan {$key}",
                'count' => $items->count(),
                'online_count' => $items->where('connection_status', 'online')->count(),
            ])
            ->values();

        return \Inertia\Inertia::render('Devices/Index', [
            'devices' => $devices,
            'groups' => $groups,
            'availableRooms' => $availableRooms,
            'filters' => $request->only(['search', 'ip', 'mac', 'room', 'status', 'group_id', 'sort']),
        ]);
    }

    public function show($id)
    {
        $device = Device::with([
            'groups',
            'configStates',
            'wallpaperState',
            'powerState',
            'screenLockState',
            'usbStorageState',
            'deploymentItems.deployment.wallpaper',
            'deploymentItems.deployment.powerProfile',
            'deploymentItems.attempts' => function ($q) {
                $q->orderBy('attempt_number', 'desc');
            }
        ])->findOrFail($id);

        return \Inertia\Inertia::render('Devices/Show', [
            'device' => $device,
        ]);
    }
}

