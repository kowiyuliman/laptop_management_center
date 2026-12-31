<?php

namespace App\Http\Controllers;

use App\DTOs\DeploymentRequest;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Wallpaper;
use App\Services\DeploymentService;
use App\Services\WallpaperService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class WallpaperController extends Controller
{
    public function index()
    {
        $wallpapers = Wallpaper::with('creator')->orderBy('id', 'desc')->get();
        $groups = DeviceGroup::withCount('devices')->get();
        $devices = Device::orderBy('hostname')->get(['id', 'hostname', 'ip_address', 'connection_status', 'mesh_device_id']);
        $totalDevices = Device::count();

        $rooms = Device::whereNotNull('ip_address')
            ->where('ip_address', 'like', '192.168.%')
            ->get(['id', 'ip_address', 'connection_status'])
            ->groupBy(fn($dev) => $dev->room_number)
            ->filter(fn($items, $key) => !empty($key))
            ->sortBy(fn($items, $key) => (int)$key)
            ->map(fn($items, $key) => [
                'number' => $key,
                'name' => "Ruangan {$key}",
                'count' => $items->count(),
                'online_count' => $items->where('connection_status', 'online')->count(),
            ])
            ->values();

        return \Inertia\Inertia::render('Wallpapers/Index', [
            'wallpapers' => $wallpapers,
            'groups' => $groups,
            'devices' => $devices,
            'totalDevices' => $totalDevices,
            'rooms' => $rooms,
        ]);
    }

    public function store(Request $request, WallpaperService $wallpaperService)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:10240'], // 10MB max
        ]);

        $wallpaper = $wallpaperService->storeWallpaper(
            file: $request->file('image'),
            name: $request->input('name'),
            description: $request->input('description'),
            userId: auth()->id()
        );

        return redirect()->route('wallpapers.index')->with('success', "Wallpaper '{$wallpaper->name}' uploaded successfully.");
    }

    public function update(Request $request, $id, WallpaperService $wallpaperService)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:10240'],
        ]);

        $wallpaper = $wallpaperService->updateWallpaper(
            id: (int)$id,
            name: $request->input('name'),
            description: $request->input('description'),
            file: $request->file('image'),
            userId: auth()->id()
        );

        return redirect()->route('wallpapers.index')->with('success', "Wallpaper '{$wallpaper->name}' berhasil diperbarui.");
    }

    public function history(Request $request)
    {
        $query = Device::with([
            'groups',
            'wallpaperState',
            'deploymentItems' => function ($q) {
                $q->whereHas('deployment', fn($dq) => $dq->where('type', 'wallpaper'))
                  ->with(['deployment.wallpaper', 'deployment.creator'])
                  ->orderBy('id', 'desc');
            }
        ]);

        if ($search = $request->input('search')) {
            $likeOp = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('hostname', $likeOp, "%{$search}%")
                  ->orWhere('ip_address', $likeOp, "%{$search}%")
                  ->orWhere('mac_address', $likeOp, "%{$search}%");
            });
        }

        if ($wallpaperId = $request->input('wallpaper_id')) {
            $query->where(function ($q) use ($wallpaperId) {
                $q->whereHas('wallpaperState', function ($sq) use ($wallpaperId) {
                    $sq->whereJsonContains('desired_config->wallpaper_id', (int)$wallpaperId);
                })->orWhereHas('deploymentItems', function ($dq) use ($wallpaperId) {
                    $dq->where('status', 'succeeded')
                       ->whereHas('deployment', fn($depQ) => $depQ->where('wallpaper_id', (int)$wallpaperId));
                });
            });
        }

        if ($groupId = $request->input('group_id')) {
            $query->whereHas('groups', fn($g) => $g->where('device_groups.id', $groupId));
        }

        $devices = $query->orderBy('hostname')->paginate(20)->withQueryString();
        $wallpapers = Wallpaper::orderBy('name')->get();
        $groups = DeviceGroup::all();

        return \Inertia\Inertia::render('Wallpapers/History', [
            'devices' => $devices,
            'wallpapers' => $wallpapers,
            'groups' => $groups,
            'filters' => $request->only(['search', 'wallpaper_id', 'group_id']),
        ]);
    }

    public function preview($id)
    {
        $wallpaper = Wallpaper::findOrFail($id);
        $path = storage_path('app/' . $wallpaper->file_path);

        if (!file_exists($path)) {
            $path = storage_path('app/private/wallpapers/' . basename($wallpaper->file_path));
        }

        if (!file_exists($path)) {
            abort(404, 'Wallpaper asset not found on disk.');
        }

        return Response::file($path, [
            'Content-Type' => $wallpaper->mime_type,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function deploy(Request $request, DeploymentService $deploymentService)
    {
        $request->validate([
            'wallpaper_id' => ['required', 'exists:wallpapers,id'],
            'target_type' => ['required', 'in:all,room,group,devices'],
            'apply_to' => ['nullable', 'in:desktop,lockscreen,both'],
            'target_room_number' => ['nullable'],
            'target_room_numbers' => ['nullable', 'array'],
            'target_group_ids' => ['nullable', 'array'],
            'target_device_ids' => ['nullable', 'array'],
        ]);

        $wallpaper = Wallpaper::findOrFail($request->input('wallpaper_id'));
        $applyTo = $request->input('apply_to', 'desktop');

        $targetLabel = match($applyTo) {
            'lockscreen' => ' [Lock Screen]',
            'both' => ' [Desktop & Lock Screen]',
            default => ' [Desktop]',
        };

        $roomTitle = '';
        if ($request->input('target_type') === 'room') {
            $roomNum = $request->input('target_room_number');
            $roomTitle = " (Ruangan {$roomNum})";
        }

        $deployReq = new DeploymentRequest(
            type: 'wallpaper',
            title: "Deploy Wallpaper: {$wallpaper->name}{$targetLabel}{$roomTitle}",
            targetType: $request->input('target_type'),
            targetRoomNumber: $request->filled('target_room_number') ? (string) $request->input('target_room_number') : null,
            targetRoomNumbers: $request->input('target_room_numbers', []),
            targetGroupIds: $request->input('target_group_ids', []),
            targetDeviceIds: $request->input('target_device_ids', []),
            wallpaperId: $wallpaper->id,
            payload: [
                'apply_to' => $applyTo,
            ],
            userId: auth()->id(),
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($deployReq);

        return redirect()->route('deployments.show', $deployment->id)
            ->with('success', 'Wallpaper deployment initiated and queued.');
    }

    public function destroy($id, WallpaperService $wallpaperService)
    {
        $wallpaperService->deleteWallpaper($id, auth()->id());
        return redirect()->route('wallpapers.index')->with('success', 'Wallpaper deleted successfully.');
    }
}

