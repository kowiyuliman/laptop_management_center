<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Deployment;
use App\Models\Device;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $query = AuditLog::with('user');

        if ($action = $request->input('action')) {
            $likeOp = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('action', $likeOp, "%{$action}%");
        }

        $logs = $query->orderBy('id', 'desc')->paginate(30)->withQueryString();

        return Inertia::render('Reports/Index', [
            'logs' => $logs,
            'filters' => [
                'action' => $request->input('action', ''),
            ],
        ]);
    }

    public function exportDevicesCsv(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="devices-inventory-' . date('Ymd-His') . '.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Hostname', 'Mesh ID', 'Ruangan', 'OS Name', 'OS Version', 'IP Address', 'MAC Address', 'Status', 'Last Seen', 'Last Synced']);

            Device::chunk(100, function ($devices) use ($handle) {
                foreach ($devices as $d) {
                    fputcsv($handle, [
                        $d->id,
                        $d->hostname,
                        $d->mesh_device_id,
                        $d->room_name ?? '—',
                        $d->os_name,
                        $d->os_version,
                        $d->ip_address,
                        $d->mac_address,
                        $d->connection_status,
                        $d->last_seen_at?->toIso8601String(),
                        $d->last_synced_at?->toIso8601String(),
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    public function exportAuditCsv(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="audit-logs-' . date('Ymd-His') . '.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'User', 'Action', 'Entity Type', 'Entity ID', 'IP Address', 'Timestamp', 'Metadata']);

            AuditLog::with('user')->chunk(100, function ($logs) use ($handle) {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->id,
                        $log->user ? $log->user->name : 'System',
                        $log->action,
                        $log->entity_type,
                        $log->entity_id,
                        $log->ip_address,
                        $log->created_at->toIso8601String(),
                        json_encode($log->metadata),
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    public function exportDeploymentCsv(Request $request, $id): StreamedResponse
    {
        $deployment = Deployment::findOrFail($id);
        $statusFilter = $request->query('status');

        $query = $deployment->items()->with('device');

        $fileSuffix = 'all';
        if ($statusFilter === 'problem' || $statusFilter === 'failed_offline' || $statusFilter === 'failed_or_offline') {
            $query->whereIn('status', ['failed', 'offline']);
            $fileSuffix = 'failed-offline';
        } elseif (in_array($statusFilter, ['failed', 'offline', 'succeeded', 'cancelled', 'pending', 'running'])) {
            $query->where('status', $statusFilter);
            $fileSuffix = $statusFilter;
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"deployment-{$deployment->id}-{$fileSuffix}-report.csv\"",
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel
            fputcsv($handle, [
                'Hostname',
                'IP Address',
                'Mesh Device ID',
                'OS',
                'Online Status',
                'Execution Status',
                'Attempts',
                'Started At',
                'Finished At',
                'Error Code',
                'Error Message',
            ]);

            $query->chunk(100, function ($items) use ($handle) {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        $item->device?->hostname ?? "Device #{$item->device_id}",
                        $item->device?->ip_address ?? '—',
                        $item->device?->mesh_device_id ?? '—',
                        $item->device?->os_name ?? '—',
                        $item->device?->is_online ? 'Online' : 'Offline',
                        $item->status,
                        $item->attempt_count,
                        $item->started_at?->toIso8601String() ?? '—',
                        $item->finished_at?->toIso8601String() ?? '—',
                        $item->last_error_code ?? '—',
                        $item->last_error_message ?? '—',
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }
}
