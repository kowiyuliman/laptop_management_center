<?php

namespace App\Http\Controllers;

use App\Models\Deployment;
use App\Models\DeploymentItem;
use App\Services\DeploymentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeploymentController extends Controller
{
    public function index(): Response
    {
        $deployments = Deployment::with(['wallpaper', 'powerProfile', 'creator'])
            ->withCount([
                'items as target_count',
                'items as succeeded_count' => fn ($q) => $q->where('status', 'succeeded'),
                'items as failed_count' => fn ($q) => $q->where('status', 'failed'),
                'items as pending_count' => fn ($q) => $q->whereIn('status', ['pending', 'running']),
            ])
            ->orderBy('id', 'desc')
            ->paginate(15);

        return Inertia::render('Deployments/Index', [
            'deployments' => $deployments,
        ]);
    }

    public function show(Request $request, $id): Response
    {
        $deployment = Deployment::with(['wallpaper', 'powerProfile', 'creator'])->findOrFail($id);

        $itemsQuery = $deployment->items()->with(['device', 'attempts']);

        if ($status = $request->input('status')) {
            $itemsQuery->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $itemsQuery->whereHas('device', function ($q) use ($search) {
                $q->where('hostname', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $items = $itemsQuery->paginate(25)->withQueryString();

        $stats = [
            'total' => $deployment->items()->count(),
            'succeeded' => $deployment->items()->where('status', 'succeeded')->count(),
            'failed' => $deployment->items()->where('status', 'failed')->count(),
            'offline' => $deployment->items()->where('status', 'offline')->count(),
            'pending' => $deployment->items()->whereIn('status', ['pending', 'running'])->count(),
        ];

        return Inertia::render('Deployments/Show', [
            'deployment' => $deployment,
            'items' => $items,
            'stats' => $stats,
            'filters' => [
                'status' => $request->input('status', ''),
                'search' => $request->input('search', ''),
            ],
        ]);
    }

    public function retry($id, DeploymentService $deploymentService)
    {
        $retriedCount = $deploymentService->retryFailed($id, auth()->id());

        return back()->with('success', "Queued retry for {$retriedCount} failed or offline device(s).");
    }

    public function cancel($id, DeploymentService $deploymentService)
    {
        $deployment = $deploymentService->cancelDeployment((int)$id, auth()->id());

        return back()->with('success', "Deployment #{$deployment->id} berhasil dibatalkan.");
    }

    public function processNow($id, DeploymentService $deploymentService)
    {
        $remaining = $deploymentService->processPendingQueue();

        return back()->with('success', "Antrean diproses. Sisa antrean di server: {$remaining}.");
    }
}
