<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\IntegrationSyncRun;
use App\Models\PowerProfile;
use App\Models\Wallpaper;
use App\Services\InventoryService;
use Illuminate\Http\Request;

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
        ]);
    }

    public function triggerSync(InventoryService $inventoryService)
    {
        $run = $inventoryService->syncInventory(auth()->id());

        if ($run->status === 'succeeded') {
            return back()->with('success', "Inventory synchronized successfully! {$run->records_processed} devices updated.");
        }

        return back()->with('error', "Inventory sync failed: {$run->error_summary}");
    }
}

