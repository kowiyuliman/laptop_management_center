<?php

namespace App\Console\Commands;

use App\DTOs\DeploymentRequest;
use App\Models\Device;
use App\Models\PowerProfile;
use App\Models\User;
use App\Services\DeploymentService;
use Illuminate\Console\Command;

class CreatePilotDeploymentCommand extends Command
{
    protected $signature = 'lmc:pilot-deploy';
    protected $description = 'Dispatches a sample pilot deployment for demonstration and verification';

    public function handle(DeploymentService $deploymentService): int
    {
        $admin = User::where('role', 'super_admin')->first();
        $profile = PowerProfile::first();
        $targetDevices = Device::online()->take(25)->pluck('id')->toArray();

        if (empty($targetDevices)) {
            $this->error('No devices found in database.');
            return Command::FAILURE;
        }

        $request = new DeploymentRequest(
            type: 'power_profile',
            title: 'Pilot Rollout: Profil Kantor Standar ke 25 Laptop',
            targetType: 'devices',
            targetDeviceIds: $targetDevices,
            powerProfileId: $profile->id,
            userId: $admin->id,
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($request);

        $this->info("Pilot deployment created successfully with ID: {$deployment->id}");
        $this->info("Targeted {$deployment->items()->count()} devices. Dispatched to queue.");

        return Command::SUCCESS;
    }
}
