<?php

namespace App\Integrations\MeshCentral;

use App\Integrations\MeshCentral\DTOs\CommandExecutionResult;

class MockMeshClient implements MeshCentralClientInterface
{
    protected array $mockGroups = [
        ['id' => 'grp_fin_01', 'name' => 'Finance Dept', 'description' => 'Laptops assigned to Finance & Accounting'],
        ['id' => 'grp_eng_02', 'name' => 'Engineering & Dev', 'description' => 'Laptops assigned to Software & DevOps Engineers'],
        ['id' => 'grp_mgt_03', 'name' => 'Management & Exec', 'description' => 'Laptops assigned to Executive Team & Managers'],
        ['id' => 'grp_hro_04', 'name' => 'HR & Operations', 'description' => 'Laptops assigned to Human Resources and General Affairs'],
        ['id' => 'grp_sls_05', 'name' => 'Sales & Marketing', 'description' => 'Laptops assigned to Commercial & Client Facing team'],
    ];

    public function testConnection(): bool
    {
        return true;
    }

    public function listDeviceGroups(): array
    {
        return $this->mockGroups;
    }

    public function listDevices(int $total = 500): array
    {
        $devices = [];
        $osList = [
            'Windows 11 Pro 23H2 (Build 22631.3880)',
            'Windows 11 Pro 22H2 (Build 22621.2428)',
            'Windows 10 Pro 22H2 (Build 19045.3803)',
        ];

        for ($i = 1; $i <= $total; $i++) {
            $group = $this->mockGroups[($i - 1) % count($this->mockGroups)];
            $prefix = match (($i - 1) % count($this->mockGroups)) {
                0 => 'LAPTOP-FIN',
                1 => 'LAPTOP-ENG',
                2 => 'LAPTOP-MGT',
                3 => 'LAPTOP-HRO',
                default => 'LAPTOP-SLS',
            };
            $hostname = sprintf('%s-%03d', $prefix, $i);
            $meshId = 'node//mock_' . substr(md5($hostname), 0, 16);
            $isOnline = ($i % 5 !== 0); // ~80% online, ~20% offline

            $devices[] = [
                'id' => $meshId,
                'name' => $hostname,
                'group_id' => $group['id'],
                'os' => $osList[$i % count($osList)],
                'ip' => '192.168.10.' . (10 + ($i % 240)),
                'online' => $isOnline,
                'last_seen' => $isOnline ? now()->subMinutes(rand(1, 15))->toIso8601String() : now()->subHours(rand(2, 72))->toIso8601String(),
            ];
        }

        return $devices;
    }

    public function uploadFile(string $meshDeviceId, string $localFilePath, string $remoteDestinationPath): bool
    {
        // Simulates remote file upload through MeshCentral
        return true;
    }

    public function runPowerShell(
        string $meshDeviceId,
        string $scriptContent,
        array $parameters = [],
        int $timeoutSeconds = 60
    ): CommandExecutionResult {
        // Simulates realistic execution behavior
        // Check if simulating offline device
        if (str_contains($meshDeviceId, '_offline') || (!app()->environment('testing') && rand(1, 100) > 95)) {
            return CommandExecutionResult::failed(
                error: 'Device is offline or unreachable via MeshCentral WebSocket.',
                exitCode: 1001,
                timeMs: 150
            );
        }

        // Determine if wallpaper or power profile based on parameters
        if (isset($parameters['WallpaperPath'])) {
            $json = [
                'success' => true,
                'message' => 'Wallpaper successfully applied via simulated agent.',
                'timestamp' => now()->toIso8601String(),
                'data' => [
                    'applied_path' => $parameters['WallpaperPath'],
                    'sha256' => $parameters['ExpectedHash'] ?? 'simulated_hash',
                    'style' => $parameters['Style'] ?? 'Fill',
                    'is_system' => true,
                    'spi_result' => 1,
                ]
            ];
            return CommandExecutionResult::successful(
                stdout: json_encode($json),
                parsedJson: $json,
                timeMs: rand(200, 800)
            );
        }

        if (isset($parameters['AcScreenTimeout'])) {
            $json = [
                'success' => true,
                'message' => 'Power & Sleep profile applied successfully via simulated agent.',
                'timestamp' => now()->toIso8601String(),
                'data' => [
                    'applied' => [
                        'ac_screen_timeout' => (int)$parameters['AcScreenTimeout'],
                        'ac_sleep_timeout' => (int)$parameters['AcSleepTimeout'],
                        'dc_screen_timeout' => (int)$parameters['DcScreenTimeout'],
                        'dc_sleep_timeout' => (int)$parameters['DcSleepTimeout'],
                    ],
                    'gpo_override_detected' => false,
                    'gpo_details' => []
                ]
            ];
            return CommandExecutionResult::successful(
                stdout: json_encode($json),
                parsedJson: $json,
                timeMs: rand(150, 600)
            );
        }

        if (isset($parameters['TimeoutMinutes'])) {
            $action = $parameters['Action'] ?? 'set';
            $timeoutMinutes = (int)($parameters['TimeoutMinutes'] ?? 5);

            $msg = ($action === 'disable' || $timeoutMinutes <= 0)
                ? "Kebijakan kunci otomatis (auto-lock) saat idle berhasil dinonaktifkan."
                : "Kebijakan kunci otomatis berhasil diterapkan: Laptop akan terkunci setelah idle {$timeoutMinutes} menit (tanpa sleep).";

            $json = [
                'success' => true,
                'message' => $msg,
                'timestamp' => now()->toIso8601String(),
                'data' => [
                    'action' => $action,
                    'timeout_minutes' => ($action === 'disable') ? 0 : $timeoutMinutes,
                    'inactivity_timeout_secs' => ($action === 'disable') ? 0 : ($timeoutMinutes * 60),
                    'status' => ($action === 'disable') ? 'disabled' : 'active',
                ]
            ];

            return CommandExecutionResult::successful(
                stdout: json_encode($json),
                parsedJson: $json,
                timeMs: rand(150, 400)
            );
        }

        if (isset($parameters['UsbStorageAction']) || (isset($parameters['Action']) && in_array(strtolower($parameters['Action']), ['block', 'unblock']))) {
            $action = strtolower($parameters['UsbStorageAction'] ?? $parameters['Action']);
            $isBlock = ($action === 'block');
            $msg = $isBlock
                ? "Penyimpanan USB (Flashdisk / Harddisk Eksternal) berhasil diblokir. Perangkat USB non-penyimpanan (Mouse, Keyboard) tetap berfungsi normal."
                : "Blokir penyimpanan USB berhasil dibuka. Flashdisk dan Harddisk Eksternal kini dapat digunakan kembali dengan normal.";

            $json = [
                'success' => true,
                'message' => $msg,
                'timestamp' => now()->toIso8601String(),
                'data' => [
                    'action' => $action,
                    'status' => $isBlock ? 'blocked' : 'unblocked',
                    'usbstor_start' => $isBlock ? 4 : 3,
                    'mouse_keyboard_allowed' => true,
                    'removable_storage_deny' => $isBlock,
                ]
            ];

            return CommandExecutionResult::successful(
                stdout: json_encode($json),
                parsedJson: $json,
                timeMs: rand(150, 400)
            );
        }

        if (isset($parameters['Action']) || isset($parameters['Password']) || isset($parameters['Username'])) {
            $username = $parameters['Username'] ?? 'User';
            $action = $parameters['Action'] ?? 'set';

            $msg = match ($action) {
                'clear' => "Kata sandi akun '{$username}' berhasil dihapus. Akun kini dapat login tanpa kata sandi.",
                'reset_default' => "Kata sandi akun '{$username}' berhasil di-reset ke default. Pengguna diwajibkan mengganti kata sandi pada saat pertama kali login.",
                default => "Kata sandi dan kebijakan keamanan akun '{$username}' berhasil diperbarui.",
            };

            $json = [
                'success' => true,
                'message' => $msg,
                'timestamp' => now()->toIso8601String(),
                'data' => [
                    'action' => $action,
                    'username' => $username,
                    'enabled' => true,
                    'user_may_change_password' => $action === 'clear' || $action === 'reset_default' || !($parameters['UserCannotChangePassword'] ?? true),
                    'password_never_expires' => $action !== 'reset_default' && (bool)($parameters['PasswordNeverExpires'] ?? true),
                    'must_change_at_next_logon' => $action === 'reset_default' || (bool)($parameters['MustChangeAtLogon'] ?? false),
                    'password_last_set' => $action === 'reset_default' ? null : now()->toIso8601String(),
                    'method' => 'Set-LocalUser',
                ]
            ];
            return CommandExecutionResult::successful(
                stdout: json_encode($json),
                parsedJson: $json,
                timeMs: rand(150, 400)
            );
        }

        // Default query response
        $json = [
            'success' => true,
            'message' => 'Simulated PowerShell command executed successfully.',
            'timestamp' => now()->toIso8601String(),
            'data' => []
        ];

        return CommandExecutionResult::successful(
            stdout: json_encode($json),
            parsedJson: $json,
            timeMs: 250
        );
    }
}

