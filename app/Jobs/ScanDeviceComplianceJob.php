<?php

namespace App\Jobs;

use App\Models\Device;
use App\Services\DeviceComplianceScannerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ScanDeviceComplianceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 60;

    public function __construct(
        public int $deviceId
    ) {
        $this->onQueue('compliance');
    }

    public function handle(DeviceComplianceScannerService $scanner): void
    {
        $device = Device::find($this->deviceId);
        if (!$device || !$device->isOnline()) {
            return;
        }

        $scanner->scanDevice($device);
    }
}
