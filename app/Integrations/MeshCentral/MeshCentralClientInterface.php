<?php

namespace App\Integrations\MeshCentral;

use App\Integrations\MeshCentral\DTOs\CommandExecutionResult;

interface MeshCentralClientInterface
{
    /**
     * Verifies server reachability and credentials.
     */
    public function testConnection(): bool;

    /**
     * Lists all device groups in MeshCentral.
     *
     * @return array<int, array{id: string, name: string, description: ?string}>
     */
    public function listDeviceGroups(): array;

    /**
     * Lists all devices connected to MeshCentral.
     *
     * @return array<int, array{id: string, name: string, group_id: ?string, os: ?string, ip: ?string, online: bool, last_seen: ?string}>
     */
    public function listDevices(): array;

    /**
     * Uploads a file (e.g. wallpaper) to a remote Windows device.
     */
    public function uploadFile(string $meshDeviceId, string $localFilePath, string $remoteDestinationPath): bool;

    /**
     * Runs an approved PowerShell script on a targeted device using allowlisted actions.
     */
    public function runPowerShell(
        string $meshDeviceId,
        string $scriptContent,
        array $parameters = [],
        int $timeoutSeconds = 60
    ): CommandExecutionResult;
}

