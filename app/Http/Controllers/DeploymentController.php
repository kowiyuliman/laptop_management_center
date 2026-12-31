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
            if ($status === 'pending') {
                $itemsQuery->whereIn('status', ['pending', 'running']);
            } else {
                $itemsQuery->where('status', $status);
            }
        }

        if ($search = $request->input('search')) {
            $likeOp = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $itemsQuery->whereHas('device', function ($q) use ($search, $likeOp) {
                $q->where('hostname', $likeOp, "%{$search}%")
                  ->orWhere('ip_address', $likeOp, "%{$search}%");
            });
        }

        $items = $itemsQuery->paginate(25)->withQueryString();

        $stats = [
            'total' => $deployment->items()->count(),
            'succeeded' => $deployment->items()->where('status', 'succeeded')->count(),
            'failed' => $deployment->items()->where('status', 'failed')->count(),
            'offline' => $deployment->items()->where('status', 'offline')->count(),
            'running' => $deployment->items()->where('status', 'running')->count(),
            'pending' => $deployment->items()->whereIn('status', ['pending', 'running'])->count(),
        ];

        // Auto-reconciliation: If all items have finished executing but the deployment
        // status is still marked queued/running or legacy partially_succeeded, resolve to final status.
        if ($stats['total'] > 0 && $stats['pending'] === 0 && in_array($deployment->status, ['queued', 'running', 'partially_succeeded'])) {
            $failedOrOffline = $stats['failed'] + $stats['offline'] + $deployment->items()->where('status', 'cancelled')->count();
            $finalStatus = $stats['succeeded'] === 0
                ? 'failed'
                : ($failedOrOffline > 0 ? 'partial' : 'succeeded');

            $deployment->update([
                'status' => $finalStatus,
                'finished_at' => $deployment->finished_at ?: now(),
            ]);
            $deployment->refresh();
        }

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

        return back()->with('success', "Memulai coba ulang untuk {$retriedCount} perangkat gagal / offline.");
    }

    public function retryItem($id, $itemId, DeploymentService $deploymentService)
    {
        $success = $deploymentService->retrySingleItem((int)$id, (int)$itemId, auth()->id());

        if ($success) {
            return back()->with('success', 'Perangkat berhasil dimasukkan kembali ke antrean untuk dicoba ulang.');
        }

        return back()->with('error', 'Perangkat tidak ditemukan atau status tidak dapat dicoba ulang.');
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
