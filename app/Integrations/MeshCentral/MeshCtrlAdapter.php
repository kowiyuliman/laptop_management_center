<?php

namespace App\Integrations\MeshCentral;

use App\Integrations\MeshCentral\DTOs\CommandExecutionResult;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class MeshCtrlAdapter implements MeshCentralClientInterface
{
    protected ?string $preferredWssUrl = null;

    public function __construct(
        protected string $url,
        protected string $user,
        protected string $password,
        protected string $meshCtrlPath = 'meshctrl',
        protected bool $ignoreTls = true,
        protected int $timeout = 60,
        protected ?string $fallbackUrl = null
    ) {}

    public function testConnection(): bool
    {
        try {
            $result = $this->executeMeshCtrl(['serverinfo']);
            return $result->success;
        } catch (\Throwable $e) {
            Log::warning('MeshCtrl connection test failed: ' . $e->getMessage());
            return false;
        }
    }

    public function listDeviceGroups(): array
    {
        $result = $this->executeMeshCtrl(['listdevicegroups', '--json']);
        if (!$result->success) {
            Log::error('Failed to list device groups from MeshCentral: ' . $result->errorMessage);
            throw new \RuntimeException('Gagal mengambil daftar grup dari MeshCentral: ' . ($result->errorMessage ?: 'Koneksi gagal'));
        }

        $parsed = CommandResultParser::parseJsonOutput($result->stdout);
        if (!is_array($parsed)) {
            throw new \RuntimeException('Respon grup dari MeshCentral tidak valid.');
        }

        return $parsed;
    }

    public function listDevices(): array
    {
        $result = $this->executeMeshCtrl(['listdevices', '--json']);
        if (!$result->success) {
            Log::error('Failed to list devices from MeshCentral: ' . $result->errorMessage);
            throw new \RuntimeException('Gagal mengambil daftar perangkat dari MeshCentral: ' . ($result->errorMessage ?: 'Koneksi gagal'));
        }

        $parsed = CommandResultParser::parseJsonOutput($result->stdout);
        if (!is_array($parsed)) {
            throw new \RuntimeException('Respon daftar perangkat dari MeshCentral tidak valid.');
        }

        return $parsed;
    }

    public function uploadFile(string $meshDeviceId, string $localFilePath, string $remoteDestinationPath): bool
    {
        if (!file_exists($localFilePath)) {
            Log::error("Local file does not exist for upload: {$localFilePath}");
            return false;
        }

        // MeshCtrl upload command places the file into the target directory specified
        $targetDir = rtrim($remoteDestinationPath, "\\/");
        if (preg_match('/\.[a-zA-Z0-9]{1,5}$/', $targetDir)) {
            $lastSlash = max((int)strrpos($targetDir, '\\'), (int)strrpos($targetDir, '/'));
            if ($lastSlash > 0) {
                $targetDir = substr($targetDir, 0, $lastSlash);
            }
        }
        if (empty($targetDir) || $targetDir === '.' || $targetDir === '\\') {
            $targetDir = 'C:\\Windows\\Temp';
        }

        $args = [
            'upload',
            "--id={$meshDeviceId}",
            "--file={$localFilePath}",
            "--target={$targetDir}",
        ];

        $result = $this->executeMeshCtrl($args, timeout: 120);
        return $result->success && (str_contains($result->stdout, 'Upload done') || (!str_contains($result->stdout, 'Upload error') && !str_contains($result->stdout, 'error')));
    }

    public function runPowerShell(
        string $meshDeviceId,
        string $scriptContent,
        array $parameters = [],
        int $timeoutSeconds = 60
    ): CommandExecutionResult {
        // Build parameter flags
        $paramArgs = [];
        foreach ($parameters as $k => $v) {
            $escaped = str_replace('"', '`"', (string)$v);
            $paramArgs[] = "-{$k} \"{$escaped}\"";
        }
        $paramStr = !empty($paramArgs) ? ' ' . implode(' ', $paramArgs) : '';

        // For scripts longer than 2000 chars, upload script to C:\Windows\Temp first
        // to prevent exceeding the Windows 8,191-character cmd.exe command line limit.
        if (strlen($scriptContent) > 2000) {
            $scriptHash = substr(md5($scriptContent), 0, 8);
            $tempFileName = "lmc_script_{$scriptHash}.ps1";
            $isolatedDir = storage_path('app/private/scripts/' . getmypid() . '_' . str_replace('.', '', uniqid('', true)));
            if (!is_dir($isolatedDir)) {
                @mkdir($isolatedDir, 0755, true);
            }
            $tempLocalPath = "{$isolatedDir}/{$tempFileName}";
            file_put_contents($tempLocalPath, $scriptContent);

            $uploaded = $this->uploadFile($meshDeviceId, $tempLocalPath, 'C:\\Windows\\Temp');
            @unlink($tempLocalPath);
            @rmdir($isolatedDir);

            if ($uploaded) {
                $remoteScriptPath = "C:\\Windows\\Temp\\{$tempFileName}";
                $runCmd = "powershell.exe -NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -File \"{$remoteScriptPath}\"{$paramStr}";
                $args = [
                    'runcommand',
                    "--id={$meshDeviceId}",
                    "--run={$runCmd}",
                    '--reply',
                ];
                return $this->executeMeshCtrl($args, timeout: $timeoutSeconds);
            }

            return new CommandExecutionResult(
                success: false,
                exitCode: 1002,
                errorMessage: 'Gagal mengunggah script PowerShell ke perangkat target (uploadFile gagal).'
            );
        }

        // For shorter scripts or fallback
        $wrappedScript = "& { {$scriptContent} }{$paramStr}";
        $psEncoded = base64_encode(mb_convert_encoding($wrappedScript, 'UTF-16LE', 'UTF-8'));
        $command = "powershell.exe -NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -EncodedCommand {$psEncoded}";

        $args = [
            'runcommand',
            "--id={$meshDeviceId}",
            "--run={$command}",
            '--reply',
        ];

        return $this->executeMeshCtrl($args, timeout: $timeoutSeconds);
    }

    protected function buildProcessEnv(): array
    {
        $env = [];
        $seenLower = [];

        foreach ((array)getenv() as $k => $v) {
            if (!is_string($k) || (!is_string($v) && !is_numeric($v))) {
                continue;
            }
            $lk = strtolower($k);
            if (!isset($seenLower[$lk])) {
                $seenLower[$lk] = $k;
                $env[$k] = (string)$v;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $defaults = [
                'SystemRoot' => $_SERVER['SystemRoot'] ?? 'C:\\Windows',
                'SystemDrive' => $_SERVER['SystemDrive'] ?? 'C:',
                'windir' => $_SERVER['windir'] ?? ($_SERVER['SystemRoot'] ?? 'C:\\Windows'),
                'COMSPEC' => $_SERVER['COMSPEC'] ?? 'C:\\Windows\\System32\\cmd.exe',
                'TEMP' => sys_get_temp_dir(),
                'TMP' => sys_get_temp_dir(),
            ];
            foreach ($defaults as $key => $val) {
                $lk = strtolower($key);
                if (!isset($seenLower[$lk]) || $env[$seenLower[$lk]] === '') {
                    $targetKey = $seenLower[$lk] ?? $key;
                    $seenLower[$lk] = $targetKey;
                    $env[$targetKey] = (string)$val;
                }
            }
        } else {
            $linuxDefaults = [
                'PATH' => '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
                'HOME' => sys_get_temp_dir(),
            ];
            foreach ($linuxDefaults as $key => $val) {
                $lk = strtolower($key);
                if (!isset($seenLower[$lk]) || $env[$seenLower[$lk]] === '') {
                    $targetKey = $seenLower[$lk] ?? $key;
                    $seenLower[$lk] = $targetKey;
                    $env[$targetKey] = (string)$val;
                }
            }
        }

        return $env;
    }

    protected function toWssUrl(string $rawUrl): string
    {
        $wss = preg_replace('/^http:\/\//i', 'ws://', trim($rawUrl));
        $wss = preg_replace('/^https:\/\//i', 'wss://', $wss);
        if (!str_starts_with($wss, 'ws://') && !str_starts_with($wss, 'wss://')) {
            $wss = 'wss://' . ltrim($wss, '/');
        }
        return $wss;
    }

    /**
     * Executes the meshctrl CLI tool via Symfony Process, with automatic LAN/WAN failover.
     *
     * @param array<int, string> $args
     */
    protected function executeMeshCtrl(array $args, int $timeout = 60): CommandExecutionResult
    {
        $start = microtime(true);

        $candidateUrls = [];
        if ($this->preferredWssUrl) {
            $candidateUrls[] = $this->preferredWssUrl;
        }
        $primaryWss = $this->toWssUrl($this->url);
        if (!in_array($primaryWss, $candidateUrls, true)) {
            $candidateUrls[] = $primaryWss;
        }
        if (!empty($this->fallbackUrl)) {
            $fallbackWss = $this->toWssUrl($this->fallbackUrl);
            if (!in_array($fallbackWss, $candidateUrls, true)) {
                $candidateUrls[] = $fallbackWss;
            }
        }

        // Extract action (first argument) as meshctrl expects [action] immediately following script
        $action = array_shift($args);
        $bundledScript = base_path('app/Integrations/MeshCentral/bin/meshctrl.cjs');
        $nodeBinary = file_exists($bundledScript) ? $this->resolveNodeBinary() : null;

        $env = $this->buildProcessEnv();
        $lastResult = null;

        foreach ($candidateUrls as $wssUrl) {
            $fullCommand = [];
            if ($nodeBinary !== null) {
                $fullCommand[] = $nodeBinary;
                $fullCommand[] = $bundledScript;
            } else {
                $fullCommand[] = $this->meshCtrlPath;
            }

            if ($action !== null) {
                $fullCommand[] = $action;
            }

            $fullCommand[] = "--url={$wssUrl}";
            $fullCommand[] = "--loginuser={$this->user}";
            $fullCommand[] = "--loginpass={$this->password}";

            if ($this->ignoreTls) {
                $fullCommand[] = '--ignore-cert';
            }

            foreach ($args as $arg) {
                $fullCommand[] = $arg;
            }

            // Pass deduplicated Windows environment (including SystemRoot for Node OpenSSL CSPRNG)
            $process = new Process($fullCommand, base_path(), $env);
            $process->setTimeout($timeout);

            try {
                $process->run();
                $elapsedMs = (int)round((microtime(true) - $start) * 1000);

                $stdout = $process->getOutput();
                $stderr = $process->getErrorOutput();
                $exitCode = $process->getExitCode() ?? 0;
                $trimmedOut = trim($stdout);

                // meshctrl.cjs exits with code 0 even when WebSocket connection or DNS fails
                $isConnectionDrop = str_starts_with($trimmedOut, 'Unable to connect to ')
                    || str_starts_with($trimmedOut, 'Unable to resolve ')
                    || str_contains($trimmedOut, 'ECONNREFUSED')
                    || str_contains($trimmedOut, 'ETIMEDOUT')
                    || str_contains($trimmedOut, 'ENOTFOUND');

                if ($isConnectionDrop) {
                    $lastResult = CommandExecutionResult::failed(
                        error: "Tidak dapat terhubung ke server MeshCentral ({$this->url}). Pastikan jaringan stabil lalu coba lagi.",
                        exitCode: 1003,
                        stderr: $stderr ?: $trimmedOut,
                        timeMs: $elapsedMs
                    );
                    // Immediately failover to next candidate URL (e.g. LAN IP 192.168.200.3)
                    continue;
                }

                if (str_contains($trimmedOut, 'Invalid login credentials') || str_contains($trimmedOut, 'Access denied')) {
                    return CommandExecutionResult::failed(
                        error: 'Kredensial login MeshCentral ditolak (Invalid login credentials).',
                        exitCode: 1004,
                        stderr: $stderr ?: $trimmedOut,
                        timeMs: $elapsedMs
                    );
                }

                if ($exitCode === 0) {
                    $this->preferredWssUrl = $wssUrl;
                    $parsed = CommandResultParser::parseJsonOutput($stdout);
                    return new CommandExecutionResult(
                        success: true,
                        exitCode: 0,
                        stdout: $stdout,
                        stderr: $stderr,
                        parsedJson: $parsed,
                        executionTimeMs: $elapsedMs
                    );
                }

                $lastResult = CommandExecutionResult::failed(
                    error: CommandResultParser::sanitizeErrorMessage($stderr ?: $stdout, $exitCode),
                    exitCode: $exitCode,
                    stderr: $stderr,
                    timeMs: $elapsedMs
                );
            } catch (\Throwable $e) {
                $elapsedMs = (int)round((microtime(true) - $start) * 1000);
                $lastResult = CommandExecutionResult::failed(
                    error: CommandResultParser::sanitizeErrorMessage($e->getMessage()),
                    exitCode: 500,
                    timeMs: $elapsedMs
                );
            }
        }

        return $lastResult ?? CommandExecutionResult::failed(error: 'Eksekusi MeshCtrl gagal.');
    }

    protected function resolveNodeBinary(): string
    {
        if (config('meshcentral.node_path') && file_exists(config('meshcentral.node_path'))) {
            return config('meshcentral.node_path');
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates = [
                'C:\\Program Files\\nodejs\\node.exe',
                'C:\\Program Files (x86)\\nodejs\\node.exe',
            ];

            if (is_dir('C:\\laragon\\bin\\nodejs')) {
                $laragonNodes = glob('C:\\laragon\\bin\\nodejs\\*\\node.exe');
                if (!empty($laragonNodes)) {
                    $candidates = array_merge($laragonNodes, $candidates);
                }
            }

            foreach ($candidates as $candidate) {
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }
        } else {
            foreach (['/usr/local/bin/node', '/usr/bin/node'] as $linuxNode) {
                if (is_executable($linuxNode)) {
                    return $linuxNode;
                }
            }
        }

        return 'node';
    }
}

