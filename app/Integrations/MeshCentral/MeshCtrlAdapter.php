<?php

namespace App\Integrations\MeshCentral;

use App\Integrations\MeshCentral\DTOs\CommandExecutionResult;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class MeshCtrlAdapter implements MeshCentralClientInterface
{
    public function __construct(
        protected string $url,
        protected string $user,
        protected string $password,
        protected string $meshCtrlPath = 'meshctrl',
        protected bool $ignoreTls = true,
        protected int $timeout = 60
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
            return [];
        }

        $parsed = CommandResultParser::parseJsonOutput($result->stdout);
        return is_array($parsed) ? $parsed : [];
    }

    public function listDevices(): array
    {
        $result = $this->executeMeshCtrl(['listdevices', '--json']);
        if (!$result->success) {
            Log::error('Failed to list devices from MeshCentral: ' . $result->errorMessage);
            return [];
        }

        $parsed = CommandResultParser::parseJsonOutput($result->stdout);
        return is_array($parsed) ? $parsed : [];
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
            $tempLocalDir = storage_path('app/private/scripts');
            if (!is_dir($tempLocalDir)) {
                @mkdir($tempLocalDir, 0755, true);
            }
            $tempLocalPath = "{$tempLocalDir}/{$tempFileName}";
            file_put_contents($tempLocalPath, $scriptContent);

            $uploaded = $this->uploadFile($meshDeviceId, $tempLocalPath, 'C:\\Windows\\Temp');
            @unlink($tempLocalPath);

            if ($uploaded) {
                $remoteScriptPath = "C:\\Windows\\Temp\\{$tempFileName}";
                $runCmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -File \"{$remoteScriptPath}\"{$paramStr}";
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
        $command = "powershell.exe -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand {$psEncoded}";

        $args = [
            'runcommand',
            "--id={$meshDeviceId}",
            "--run={$command}",
            '--reply',
        ];

        return $this->executeMeshCtrl($args, timeout: $timeoutSeconds);
    }

    /**
     * Executes the meshctrl CLI tool via Symfony Process.
     *
     * @param array<int, string> $args
     */
    protected function executeMeshCtrl(array $args, int $timeout = 60): CommandExecutionResult
    {
        $start = microtime(true);

        // Normalize URL to wss:// for MeshCtrl
        $wssUrl = preg_replace('/^http:\/\//i', 'ws://', $this->url);
        $wssUrl = preg_replace('/^https:\/\//i', 'wss://', $wssUrl);
        if (!str_starts_with($wssUrl, 'ws://') && !str_starts_with($wssUrl, 'wss://')) {
            $wssUrl = 'wss://' . ltrim($wssUrl, '/');
        }

        // Extract action (first argument) as meshctrl expects [action] immediately following script
        $action = array_shift($args);
        $fullCommand = [];

        // Determine executable: prefer bundled meshctrl.cjs with node if meshctrl command not available
        $bundledScript = base_path('app/Integrations/MeshCentral/bin/meshctrl.cjs');
        if (file_exists($bundledScript)) {
            $nodeBinary = $this->resolveNodeBinary();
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

        // Pass inherited environment variables to avoid ncrypto assertion failures on Windows
        $env = !empty($_SERVER) ? array_merge(getenv(), $_SERVER) : getenv();
        if (PHP_OS_FAMILY === 'Windows') {
            if (empty($env['SystemRoot'])) {
                $env['SystemRoot'] = $_SERVER['SystemRoot'] ?? 'C:\\Windows';
            }
            if (empty($env['WINDIR'])) {
                $env['WINDIR'] = $env['SystemRoot'];
            }
        }
        $process = new Process($fullCommand, base_path(), $env);
        $process->setTimeout($timeout);

        try {
            $process->run();
            $elapsedMs = (int)round((microtime(true) - $start) * 1000);

            $stdout = $process->getOutput();
            $stderr = $process->getErrorOutput();
            $exitCode = $process->getExitCode() ?? 0;

            if ($exitCode === 0) {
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

            return CommandExecutionResult::failed(
                error: CommandResultParser::sanitizeErrorMessage($stderr ?: $stdout, $exitCode),
                exitCode: $exitCode,
                stderr: $stderr,
                timeMs: $elapsedMs
            );
        } catch (\Throwable $e) {
            $elapsedMs = (int)round((microtime(true) - $start) * 1000);
            return CommandExecutionResult::failed(
                error: CommandResultParser::sanitizeErrorMessage($e->getMessage()),
                exitCode: 500,
                timeMs: $elapsedMs
            );
        }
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
        }

        return 'node';
    }
}

