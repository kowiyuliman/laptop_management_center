<?php

namespace App\Jobs;

use App\Integrations\MeshCentral\MeshCentralClientInterface;
use App\Models\Deployment;
use App\Models\DeploymentAttempt;
use App\Models\DeploymentItem;
use App\Models\DeviceConfigState;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class UpdatePasswordJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        public int $deploymentItemId
    ) {}

    public function handle(MeshCentralClientInterface $meshClient): void
    {
        $item = DeploymentItem::with(['deployment', 'device'])->find($this->deploymentItemId);
        if (!$item || !$item->deployment || !$item->device) {
            return;
        }

        if ($item->deployment->status === 'cancelled' || $item->status === 'cancelled') {
            return;
        }

        $deployment = $item->deployment;
        $device = $item->device;
        $payload = $deployment->payload ?? [];

        $actionType = $payload['action_type'] ?? 'set';
        $encryptedPassword = $payload['password_encrypted'] ?? null;
        $username = $payload['username'] ?? 'User';
        $mustChangeAtLogon = (bool)($payload['must_change_at_logon'] ?? ($actionType === 'reset_default'));
        $userCannotChange = (bool)($payload['user_cannot_change_password'] ?? ($actionType === 'set'));
        $passwordNeverExpires = (bool)($payload['password_never_expires'] ?? ($actionType === 'set'));

        $plainOldPassword = '';
        if (!empty($payload['old_password_encrypted'])) {
            try {
                $plainOldPassword = Crypt::decryptString($payload['old_password_encrypted']);
            } catch (\Throwable $e) {
                $plainOldPassword = '';
            }
        }

        $plainPassword = '';
        if ($actionType === 'clear' || $actionType === 'update_policy' || $actionType === 'unlock') {
            $plainPassword = '';
        } elseif ($encryptedPassword) {
            try {
                $plainPassword = Crypt::decryptString($encryptedPassword);
            } catch (\Throwable $e) {
                $item->update([
                    'status' => 'failed',
                    'last_error_code' => 'DECRYPT_FAIL',
                    'last_error_message' => 'Unable to decrypt password payload for deployment.',
                ]);
                return;
            }
        } elseif ($actionType === 'reset_default') {
            $plainPassword = config('meshcentral.default_user_password', 'mptb1234');
        } else {
            $item->update([
                'status' => 'failed',
                'last_error_code' => '400',
                'last_error_message' => 'Password payload missing or invalid.',
            ]);
            return;
        }

        $item->increment('attempt_count');
        $attemptNumber = $item->attempt_count;
        $startTime = now();

        $item->update([
            'status' => 'running',
            'started_at' => $startTime,
        ]);

        // 1. Verify connection status
        if (!$device->isOnline()) {
            $errorMsg = 'Device is currently offline in MeshCentral.';
            $item->update([
                'status' => 'offline',
                'finished_at' => now(),
                'last_error_code' => 'OFFLINE',
                'last_error_message' => $errorMsg,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => 1001,
                'started_at' => $startTime,
                'finished_at' => now(),
                'result_summary' => $errorMsg,
            ]);

            $this->updateDeploymentProgress($deployment);
            return;
        }

        // 2. Prepare script
        $scriptPath = resource_path('scripts/windows/Set-LocalAccountPassword.ps1');
        $scriptContent = File::exists($scriptPath) ? File::get($scriptPath) : '';

        // 3. Execute PowerShell via MeshCentral
        $maxPasswordAgeDays = (int)($payload['max_password_age_days'] ?? 30);

        $parameters = [
            'Action' => $actionType,
            'Username' => $username,
            'MustChangeAtLogon' => $mustChangeAtLogon ? '1' : '0',
            'UserCannotChangePassword' => $userCannotChange ? '1' : '0',
            'PasswordNeverExpires' => $passwordNeverExpires ? '1' : '0',
            'MaxPasswordAgeDays' => (string)$maxPasswordAgeDays,
            'OldPassword' => $plainOldPassword,
        ];

        if ($actionType !== 'clear' && $actionType !== 'update_policy' && $actionType !== 'unlock') {
            $parameters['Password'] = $plainPassword;
        }

        $execResult = $meshClient->runPowerShell(
            meshDeviceId: $device->mesh_device_id,
            scriptContent: $scriptContent,
            parameters: $parameters,
            timeoutSeconds: 60
        );

        $endTime = now();

        $isSuccessful = $execResult->success && (
            (!empty($execResult->parsedJson) && !empty($execResult->parsedJson['success']))
            || (str_contains($execResult->stdout, '"success":true') || str_contains($execResult->stdout, '"success": true'))
        );

        if ($isSuccessful) {
            $data = $execResult->parsedJson['data'] ?? [];

            $item->update([
                'status' => 'succeeded',
                'finished_at' => $endTime,
                'last_error_code' => null,
                'last_error_message' => null,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'succeeded',
                'exit_code' => 0,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => $execResult->parsedJson['message'] ?? 'Kata sandi dan kebijakan keamanan akun Windows berhasil diperbarui.',
            ]);

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => "password_{$username}"],
                [
                    'desired_config' => [
                        'username' => $username,
                        'user_cannot_change_password' => $userCannotChange,
                        'password_never_expires' => $passwordNeverExpires,
                    ],
                    'reported_config' => $data,
                    'last_verified_at' => $endTime,
                    'sync_status' => 'in_sync',
                ]
            );
        } else {
            $errorMsg = $execResult->errorMessage;
            if (empty($errorMsg) && !empty($execResult->parsedJson['message'])) {
                $errorMsg = $execResult->parsedJson['message'];
            }
            if (empty($errorMsg)) {
                $errorMsg = trim($execResult->stderr ?: $execResult->stdout) ?: 'Script eksekusi tidak mengembalikan respons sukses.';
            }
            $errorMsg = substr($errorMsg, 0, 1000);

            $item->update([
                'status' => 'failed',
                'finished_at' => $endTime,
                'last_error_code' => (string)($execResult->exitCode ?? 1),
                'last_error_message' => $errorMsg,
            ]);

            DeploymentAttempt::create([
                'deployment_item_id' => $item->id,
                'attempt_number' => $attemptNumber,
                'result' => 'failed',
                'exit_code' => $execResult->exitCode ?? 1,
                'started_at' => $startTime,
                'finished_at' => $endTime,
                'result_summary' => $errorMsg,
            ]);

            DeviceConfigState::updateOrCreate(
                ['device_id' => $device->id, 'config_type' => "password_{$username}"],
                [
                    'sync_status' => 'mismatch',
                    'last_verified_at' => $endTime,
                ]
            );
        }

        $this->updateDeploymentProgress($deployment);
    }

    protected function updateDeploymentProgress(Deployment $deployment): void
    {
        $total = $deployment->items()->count();
        $pending = $deployment->items()->whereIn('status', ['pending', 'running'])->count();

        if ($pending === 0 && $total > 0) {
            $failed = $deployment->items()->whereIn('status', ['failed', 'offline', 'cancelled'])->count();
            $succeeded = $deployment->items()->where('status', 'succeeded')->count();

            $finalStatus = 'succeeded';
            if ($succeeded === 0) {
                $finalStatus = 'failed';
            } elseif ($failed > 0) {
                $finalStatus = 'partial';
            }

            $deployment->update([
                'status' => $finalStatus,
                'finished_at' => now(),
            ]);
        } elseif ($deployment->status === 'queued') {
            $deployment->update(['status' => 'running', 'started_at' => now()]);
        }
    }
}

