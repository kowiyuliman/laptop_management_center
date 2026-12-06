<?php

namespace App\Jobs;

use App\Models\Deployment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessDeploymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $deploymentId
    ) {}

    public function handle(): void
    {
        $deployment = Deployment::with('items')->find($this->deploymentId);
        if (!$deployment || $deployment->status === 'cancelled') {
            return;
        }

        $deployment->update([
            'status' => 'running',
            'started_at' => now(),
        ]);

        foreach ($deployment->items as $item) {
            if ($item->status !== 'succeeded') {
                if ($deployment->type === 'wallpaper') {
                    ApplyWallpaperJob::dispatch($item->id);
                } elseif ($deployment->type === 'power_profile') {
                    ApplyPowerProfileJob::dispatch($item->id);
                } elseif ($deployment->type === 'password') {
                    UpdatePasswordJob::dispatch($item->id);
                } elseif ($deployment->type === 'screen_lock') {
                    ApplyScreenLockJob::dispatch($item->id);
                } elseif ($deployment->type === 'usb_storage') {
                    ApplyUsbStorageJob::dispatch($item->id);
                } elseif ($deployment->type === 'power_action') {
                    ApplyPowerActionJob::dispatch($item->id);
                } elseif ($deployment->type === 'software') {
                    ApplySoftwareJob::dispatch($item->id);
                }
            }
        }
    }
}

