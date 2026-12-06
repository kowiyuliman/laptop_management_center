<?php

namespace App\Jobs;

use App\Models\DeploymentItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RetryDeploymentItemJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $deploymentItemId
    ) {}

    public function handle(): void
    {
        $item = DeploymentItem::with('deployment')->find($this->deploymentItemId);
        if (!$item || !$item->deployment || $item->deployment->status === 'cancelled') {
            return;
        }

        $item->update([
            'status' => 'pending',
            'started_at' => null,
            'finished_at' => null,
        ]);

        if ($item->deployment->type === 'wallpaper') {
            ApplyWallpaperJob::dispatch($item->id);
        } elseif ($item->deployment->type === 'power_profile') {
            ApplyPowerProfileJob::dispatch($item->id);
        } elseif ($item->deployment->type === 'password') {
            UpdatePasswordJob::dispatch($item->id);
        } elseif ($item->deployment->type === 'screen_lock') {
            ApplyScreenLockJob::dispatch($item->id);
        } elseif ($item->deployment->type === 'usb_storage') {
            ApplyUsbStorageJob::dispatch($item->id);
        } elseif ($item->deployment->type === 'power_action') {
            ApplyPowerActionJob::dispatch($item->id);
        } elseif ($item->deployment->type === 'software') {
            ApplySoftwareJob::dispatch($item->id);
        }
    }
}

