<?php

namespace App\Http\Controllers;

use App\DTOs\DeploymentRequest;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\PowerProfile;
use App\Services\DeploymentService;
use App\Services\PowerProfileService;
use Illuminate\Http\Request;

class PowerProfileController extends Controller
{
    public function index()
    {
        $profiles = PowerProfile::with('creator')->orderBy('id', 'desc')->get();
        $groups = DeviceGroup::withCount('devices')->get();
        $devices = Device::orderBy('hostname')->get(['id', 'hostname', 'ip_address', 'connection_status', 'mesh_device_id']);
        $totalDevices = Device::count();

        // Calculate active rooms from IP subnet 192.168.[room].x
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

        return \Inertia\Inertia::render('PowerProfiles/Index', [
            'profiles' => $profiles,
            'groups' => $groups,
            'devices' => $devices,
            'totalDevices' => $totalDevices,
            'rooms' => $rooms,
        ]);
    }

    public function store(Request $request, PowerProfileService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'ac_screen_timeout' => ['required', 'integer', 'min:0', 'max:720'],
            'ac_sleep_timeout' => ['required', 'integer', 'min:0', 'max:720'],
            'dc_screen_timeout' => ['required', 'integer', 'min:0', 'max:720'],
            'dc_sleep_timeout' => ['required', 'integer', 'min:0', 'max:720'],
        ]);

        $profile = $service->createProfile($data, auth()->id());

        return redirect()->route('power-profiles.index')
            ->with('success', "Power profile '{$profile->name}' created successfully.");
    }

    public function update(Request $request, $id, PowerProfileService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'ac_screen_timeout' => ['required', 'integer', 'min:0', 'max:720'],
            'ac_sleep_timeout' => ['required', 'integer', 'min:0', 'max:720'],
            'dc_screen_timeout' => ['required', 'integer', 'min:0', 'max:720'],
            'dc_sleep_timeout' => ['required', 'integer', 'min:0', 'max:720'],
        ]);

        $profile = $service->updateProfile($id, $data, auth()->id());

        return redirect()->route('power-profiles.index')
            ->with('success', "Power profile '{$profile->name}' updated successfully.");
    }

    public function duplicate($id, PowerProfileService $service)
    {
        $profile = $service->duplicateProfile($id, auth()->id());
        return redirect()->route('power-profiles.index')
            ->with('success', "Profile duplicated as '{$profile->name}'.");
    }

    public function deploy(Request $request, DeploymentService $deploymentService)
    {
        $request->validate([
            'power_profile_id' => ['required', 'exists:power_profiles,id'],
            'target_type' => ['required', 'in:all,room,group,devices'],
            'target_room_number' => ['nullable'],
            'target_group_ids' => ['nullable', 'array'],
            'target_device_ids' => ['nullable', 'array'],
        ]);

        $profile = PowerProfile::findOrFail($request->input('power_profile_id'));

        $roomTitle = '';
        if ($request->input('target_type') === 'room') {
            $roomNum = $request->input('target_room_number');
            $roomTitle = " (Ruangan {$roomNum})";
        }

        $deployReq = new DeploymentRequest(
            type: 'power_profile',
            title: "Apply Power Profile: {$profile->name}{$roomTitle}",
            targetType: $request->input('target_type'),
            targetRoomNumber: $request->filled('target_room_number') ? (string) $request->input('target_room_number') : null,
            targetGroupIds: $request->input('target_group_ids', []),
            targetDeviceIds: $request->input('target_device_ids', []),
            powerProfileId: $profile->id,
            userId: auth()->id(),
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($deployReq);

        return redirect()->route('deployments.show', $deployment->id)
            ->with('success', 'Power & Sleep configuration deployment initiated.');
    }

    public function destroy($id, PowerProfileService $service)
    {
        $profile = PowerProfile::findOrFail($id);
        $name = $profile->name;
        $service->deleteProfile($id, auth()->id());
        return redirect()->route('power-profiles.index')
            ->with('success', "Profil power & sleep '{$name}' berhasil dihapus.");
    }
}

