<?php

namespace App\Http\Controllers;

use App\DTOs\DeploymentRequest;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceConfigState;
use App\Models\DeviceGroup;
use App\Models\SoftwarePackage;
use App\Services\DeploymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SoftwareController extends Controller
{
    public function index()
    {
        $packages = SoftwarePackage::with('creator')->orderBy('name')->get();

        $recentDeployments = Deployment::where('type', 'software')
            ->with(['creator', 'items.device'])
            ->withCount([
                'items as total_items',
                'items as succeeded_items' => fn($q) => $q->where('status', 'succeeded'),
                'items as failed_items' => fn($q) => $q->whereIn('status', ['failed', 'offline']),
            ])
            ->orderBy('id', 'desc')
            ->paginate(10);

        $groups = DeviceGroup::withCount('devices')->get();
        $devices = Device::orderBy('hostname')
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
            'total_packages' => $packages->count(),
            'total_devices' => $totalDevices,
            'online_count' => Device::where('connection_status', 'online')->count(),
            'offline_count' => Device::where('connection_status', 'offline')->count(),
            'total_deployments' => Deployment::where('type', 'software')->count(),
        ];

        return Inertia::render('Software/Index', [
            'packages' => $packages,
            'recentDeployments' => $recentDeployments,
            'groups' => $groups,
            'devices' => $devices,
            'totalDevices' => $totalDevices,
            'rooms' => $rooms,
            'stats' => $stats,
        ]);
    }

    public function storePackage(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'source_type' => ['required', 'in:winget,url,installer_file,registry'],
            'package_id' => ['nullable', 'string', 'max:255'],
            'download_url' => ['nullable', 'url', 'max:1000'],
            'installer_type' => ['nullable', 'in:exe,msi'],
            'install_args' => ['nullable', 'string', 'max:500'],
            'uninstall_args' => ['nullable', 'string', 'max:500'],
            'process_names' => ['nullable', 'string', 'max:255'],
            'installer_file' => ['nullable', 'file', 'max:524288'], // 512MB max
        ]);

        $filePath = null;
        $fileName = null;
        $fileSize = null;

        if ($request->hasFile('installer_file')) {
            $file = $request->file('installer_file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $filePath = $file->store('installers', 'public');
            $ext = strtolower($file->getClientOriginalExtension());
            $validated['installer_type'] = $ext === 'msi' ? 'msi' : 'exe';
        }

        $package = SoftwarePackage::create([
            'name' => $validated['name'],
            'version' => $validated['version'] ?: 'Latest',
            'category' => $validated['category'] ?: 'General',
            'description' => $validated['description'] ?? null,
            'source_type' => $validated['source_type'],
            'package_id' => $validated['package_id'] ?? null,
            'download_url' => $validated['download_url'] ?? null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'installer_type' => $validated['installer_type'] ?? 'exe',
            'install_args' => $validated['install_args'] ?? null,
            'uninstall_args' => $validated['uninstall_args'] ?? null,
            'process_names' => $validated['process_names'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', "Paket software '{$package->name}' berhasil ditambahkan ke katalog.");
    }

    public function updatePackage(Request $request, SoftwarePackage $package)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'source_type' => ['required', 'in:winget,url,installer_file,registry'],
            'package_id' => ['nullable', 'string', 'max:255'],
            'download_url' => ['nullable', 'url', 'max:1000'],
            'installer_type' => ['nullable', 'in:exe,msi'],
            'install_args' => ['nullable', 'string', 'max:500'],
            'uninstall_args' => ['nullable', 'string', 'max:500'],
            'process_names' => ['nullable', 'string', 'max:255'],
            'installer_file' => ['nullable', 'file', 'max:524288'],
        ]);

        if ($request->hasFile('installer_file')) {
            if ($package->file_path && Storage::disk('public')->exists($package->file_path)) {
                Storage::disk('public')->delete($package->file_path);
            }

            $file = $request->file('installer_file');
            $validated['file_name'] = $file->getClientOriginalName();
            $validated['file_size'] = $file->getSize();
            $validated['file_path'] = $file->store('installers', 'public');
            $ext = strtolower($file->getClientOriginalExtension());
            $validated['installer_type'] = $ext === 'msi' ? 'msi' : 'exe';
        }

        $package->update($validated);

        return redirect()->back()->with('success', "Paket software '{$package->name}' berhasil diperbarui.");
    }

    public function destroyPackage(SoftwarePackage $package)
    {
        if ($package->file_path && Storage::disk('public')->exists($package->file_path)) {
            Storage::disk('public')->delete($package->file_path);
        }

        $name = $package->name;
        $package->delete();

        return redirect()->back()->with('success', "Paket software '{$name}' berhasil dihapus dari katalog.");
    }

    public function deploy(Request $request, DeploymentService $deploymentService)
    {
        // Support both array and single target ID
        if ($request->filled('target_group_id')) {
            $groupIds = (array)$request->input('target_group_ids', []);
            $groupIds[] = $request->input('target_group_id');
            $request->merge(['target_group_ids' => array_values(array_unique($groupIds))]);
        }

        if ($request->filled('target_device_id')) {
            $deviceIds = (array)$request->input('target_device_ids', []);
            $deviceIds[] = $request->input('target_device_id');
            $request->merge(['target_device_ids' => array_values(array_unique($deviceIds))]);
        }

        // If package is referenced from catalog, pre-fill missing fields before validation
        if ($request->filled('package_id_reference')) {
            $refPkg = SoftwarePackage::find($request->input('package_id_reference'));
            if ($refPkg) {
                if (!$request->filled('name')) {
                    $request->merge(['name' => $refPkg->name]);
                }
                if (!$request->filled('source_type')) {
                    $request->merge(['source_type' => $refPkg->source_type]);
                }
                if (!$request->filled('package_id')) {
                    $request->merge(['package_id' => $refPkg->package_id]);
                }
                if (!$request->filled('installer_type')) {
                    $request->merge(['installer_type' => $refPkg->installer_type]);
                }
            }
        }

        $request->validate([
            'action' => ['required', 'in:install,update,uninstall'],
            'package_id_reference' => ['nullable', 'exists:software_packages,id'],
            'name' => ['required', 'string', 'max:255'],
            'source_type' => ['required', 'in:winget,url,installer_file,registry'],
            'package_id' => ['nullable', 'string', 'max:255'],
            'download_url' => ['nullable', 'url', 'max:1000'],
            'installer_type' => ['nullable', 'in:exe,msi'],
            'custom_args' => ['nullable', 'string', 'max:500'],
            'kill_processes' => ['nullable', 'string', 'max:255'],
            'target_type' => ['required', 'in:all,room,group,devices'],
            'target_room_number' => ['nullable', 'required_if:target_type,room'],
            'target_group_ids' => ['nullable', 'array'],
            'target_device_ids' => ['nullable', 'array'],
        ]);

        $targetGroupIds = [];
        $targetDeviceIds = [];

        if ($request->input('target_type') === 'group') {
            $targetGroupIds = (array)$request->input('target_group_ids', []);
            if (empty($targetGroupIds)) {
                return back()->withErrors(['target_group_ids' => 'Silakan pilih minimal satu grup perangkat.']);
            }
        } elseif ($request->input('target_type') === 'devices') {
            $targetDeviceIds = (array)$request->input('target_device_ids', []);
            if (empty($targetDeviceIds)) {
                return back()->withErrors(['target_device_ids' => 'Silakan pilih minimal satu perangkat laptop.']);
            }
        } else {
            $targetDeviceIds = (array)$request->input('target_device_ids', []);
        }

        $action = $request->input('action', 'install');
        $sourceType = $request->input('source_type', 'winget');
        $packageName = $request->input('name');
        $packageId = $request->input('package_id');
        $downloadUrl = $request->input('download_url');
        $installerType = $request->input('installer_type', 'exe');
        $customArgs = $request->input('custom_args');
        $killProcesses = $request->input('kill_processes');
        $filePath = null;

        // If referenced from an existing package in catalog
        if ($request->filled('package_id_reference')) {
            $pkg = SoftwarePackage::find($request->input('package_id_reference'));
            if ($pkg) {
                $filePath = $pkg->file_path;
                if (empty($customArgs)) {
                    $customArgs = $action === 'uninstall' ? $pkg->uninstall_args : $pkg->install_args;
                }
                if (empty($killProcesses)) {
                    $killProcesses = $pkg->process_names;
                }
            }
        }

        $actionLabel = match ($action) {
            'install' => 'Install (Pasang)',
            'update' => 'Update (Perbarui)',
            'uninstall' => 'Uninstall (Copot)',
            default => 'Kelola',
        };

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

        $title = "{$actionLabel} {$packageName} [" . strtoupper($sourceType) . "]{$scopeTitle}";

        $payload = [
            'action' => $action,
            'source_type' => $sourceType,
            'package_name' => $packageName,
            'name' => $packageName,
            'package_id' => $packageId,
            'download_url' => $downloadUrl,
            'file_path' => $filePath,
            'installer_type' => $installerType,
            'custom_args' => $customArgs,
            'install_args' => $customArgs,
            'kill_processes' => $killProcesses,
        ];

        $deployReq = new DeploymentRequest(
            type: 'software',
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

        return redirect()->route('deployments.show', $deployment->id)
            ->with('success', "Perintah {$actionLabel} {$packageName} berhasil dimasukkan ke antrean deployment.");
    }
}

