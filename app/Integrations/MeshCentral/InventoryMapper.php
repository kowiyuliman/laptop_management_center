<?php

namespace App\Integrations\MeshCentral;

class InventoryMapper
{
    /**
     * Maps raw device data from MeshCentral to LMC Device model attributes.
     */
    public static function mapDevice(array $raw): array
    {
        $meshId = $raw['_id'] ?? $raw['id'] ?? $raw['nodeid'] ?? null;
        $hostname = !empty($raw['name']) ? $raw['name'] : (!empty($raw['rname']) ? $raw['rname'] : ($raw['hostname'] ?? 'LAP-UNKNOWN'));
        $groupId = $raw['meshid'] ?? $raw['group_id'] ?? null;
        $ip = $raw['ip'] ?? $raw['host'] ?? ($raw['agent']['ip'] ?? null);
        $os = $raw['osdesc'] ?? $raw['os'] ?? 'Microsoft Windows';
        // Bit 0 (1) in MeshCentral's `conn` bitmask indicates an active MeshAgent connection.
        // Values like 4 (Intel AMT only) mean the MeshAgent itself is offline.
        $conn = isset($raw['conn']) ? (int)$raw['conn'] : 0;
        $online = (($conn & 1) !== 0) || !empty($raw['online']);

        if ($online) {
            $lastSeen = now();
        } elseif (!empty($raw['agct'])) {
            $ts = strlen((string)$raw['agct']) > 10 ? (int)($raw['agct'] / 1000) : (int)$raw['agct'];
            $lastSeen = now()->setTimestamp($ts);
        } elseif (!empty($raw['lastseen'])) {
            $ts = strlen((string)$raw['lastseen']) > 10 ? (int)($raw['lastseen'] / 1000) : (int)$raw['lastseen'];
            $lastSeen = now()->setTimestamp($ts);
        } else {
            $lastSeen = now()->subHours(1);
        }

        return [
            'mesh_device_id' => $meshId,
            'mesh_group_id' => $groupId,
            'hostname' => trim($hostname),
            'os_name' => 'Microsoft Windows',
            'os_version' => $os,
            'ip_address' => $ip,
            'connection_status' => $online ? 'online' : 'offline',
            'last_seen_at' => $lastSeen,
            'last_synced_at' => now(),
        ];
    }

    /**
     * Maps raw device group data from MeshCentral to LMC DeviceGroup model attributes.
     */
    public static function mapGroup(array $raw): array
    {
        $groupId = $raw['_id'] ?? $raw['id'] ?? $raw['meshid'] ?? null;
        $name = $raw['name'] ?? 'Default Group';
        $description = $raw['desc'] ?? null;

        return [
            'mesh_group_id' => $groupId,
            'name' => $name,
            'description' => $description,
            'source' => 'meshcentral',
        ];
    }
}

