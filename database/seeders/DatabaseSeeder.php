<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceConfigState;
use App\Models\DeviceGroup;
use App\Models\PowerProfile;
use App\Models\User;
use App\Models\Wallpaper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users (RBAC)
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@lmc.local'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        $itAdmin = User::updateOrCreate(
            ['email' => 'itadmin@lmc.local'],
            [
                'name' => 'IT Operations Admin',
                'password' => Hash::make('password'),
                'role' => 'it_admin',
                'is_active' => true,
            ]
        );

        $auditor = User::updateOrCreate(
            ['email' => 'auditor@lmc.local'],
            [
                'name' => 'IT Security Auditor',
                'password' => Hash::make('password'),
                'role' => 'auditor',
                'is_active' => true,
            ]
        );

        // 2. Seed Device Groups (Mock only)
        $isMock = config('meshcentral.driver') === 'mock';
        $createdGroups = [];
        if ($isMock) {
            $groups = [
                ['name' => 'Finance Dept', 'description' => 'Laptops assigned to Finance & Accounting', 'mesh_group_id' => 'grp_fin_01'],
                ['name' => 'Engineering & Dev', 'description' => 'Laptops assigned to Software & DevOps Engineers', 'mesh_group_id' => 'grp_eng_02'],
                ['name' => 'Management & Exec', 'description' => 'Laptops assigned to Executive Team & Managers', 'mesh_group_id' => 'grp_mgt_03'],
                ['name' => 'HR & Operations', 'description' => 'Laptops assigned to Human Resources and General Affairs', 'mesh_group_id' => 'grp_hro_04'],
                ['name' => 'Sales & Marketing', 'description' => 'Laptops assigned to Commercial & Client Facing team', 'mesh_group_id' => 'grp_sls_05'],
            ];

            foreach ($groups as $grp) {
                $createdGroups[] = DeviceGroup::updateOrCreate(
                    ['name' => $grp['name']],
                    [
                        'description' => $grp['description'],
                        'mesh_group_id' => $grp['mesh_group_id'],
                        'source' => 'meshcentral',
                    ]
                );
            }
        }

        // 3. Seed Power Profiles (PRD Section 2D)
        $standardProfile = PowerProfile::updateOrCreate(
            ['name' => 'Kantor — Standar'],
            [
                'description' => 'Profil standar kantor: Screen off 15m (AC), Sleep 30m (AC); Screen off 5m (DC), Sleep 15m (DC)',
                'ac_screen_timeout' => 15,
                'ac_sleep_timeout' => 30,
                'dc_screen_timeout' => 5,
                'dc_sleep_timeout' => 15,
                'is_active' => true,
                'created_by' => $superAdmin->id,
            ]
        );

        $devProfile = PowerProfile::updateOrCreate(
            ['name' => 'High Performance - Dev'],
            [
                'description' => 'Profil untuk kompilasi dan server lokal: Screen off 60m (AC), Sleep tidak aktif (AC)',
                'ac_screen_timeout' => 60,
                'ac_sleep_timeout' => 0,
                'dc_screen_timeout' => 15,
                'dc_sleep_timeout' => 30,
                'is_active' => true,
                'created_by' => $itAdmin->id,
            ]
        );

        $ecoProfile = PowerProfile::updateOrCreate(
            ['name' => 'Energy Saver - Mobile'],
            [
                'description' => 'Profil hemat daya untuk bepergian: Screen off 5m (AC), Sleep 10m (AC); Screen off 2m (DC), Sleep 5m (DC)',
                'ac_screen_timeout' => 5,
                'ac_sleep_timeout' => 10,
                'dc_screen_timeout' => 2,
                'dc_sleep_timeout' => 5,
                'is_active' => true,
                'created_by' => $itAdmin->id,
            ]
        );

        // 4. Seed Corporate Wallpaper (create sample image if not exists)
        $wallpaperDir = storage_path('app/private/wallpapers');
        if (!is_dir($wallpaperDir)) {
            mkdir($wallpaperDir, 0755, true);
        }
        $sampleWallpaperPath = $wallpaperDir . '/corporate-standard-2026.png';
        if (!file_exists($sampleWallpaperPath) && extension_loaded('gd')) {
            $img = imagecreatetruecolor(1920, 1080);
            $bg = imagecolorallocate($img, 15, 23, 42); // dark slate 900
            $accent = imagecolorallocate($img, 37, 99, 235); // blue 600
            $textCol = imagecolorallocate($img, 248, 250, 252);
            imagefill($img, 0, 0, $bg);
            imagefilledrectangle($img, 0, 1040, 1920, 1080, $accent);
            imagestring($img, 5, 850, 520, 'CORPORATE WORKSPACE 2026', $textCol);
            imagestring($img, 3, 860, 560, 'Laptop Management Center', $textCol);
            imagepng($img, $sampleWallpaperPath);
            imagedestroy($img);
        }

        $standardWallpaper = Wallpaper::updateOrCreate(
            ['name' => 'Corporate Standard 2026'],
            [
                'description' => 'Wallpaper resmi perusahaan dengan branding dan security notice.',
                'file_path' => 'private/wallpapers/corporate-standard-2026.png',
                'mime_type' => 'image/png',
                'file_size' => file_exists($sampleWallpaperPath) ? filesize($sampleWallpaperPath) : 1024,
                'sha256' => file_exists($sampleWallpaperPath) ? hash_file('sha256', $sampleWallpaperPath) : null,
                'created_by' => $superAdmin->id,
                'is_active' => true,
            ]
        );

        // 5. Seed Devices
        if ($isMock && !empty($createdGroups)) {
            $osOptions = [
                'Windows 11 Pro 23H2',
                'Windows 11 Pro 22H2',
                'Windows 10 Pro 22H2',
            ];

            for ($i = 1; $i <= 100; $i++) {
                $groupIndex = ($i - 1) % count($createdGroups);
                $selectedGroup = $createdGroups[$groupIndex];
                $prefix = match ($groupIndex) {
                    0 => 'LAPTOP-FIN',
                    1 => 'LAPTOP-ENG',
                    2 => 'LAPTOP-MGT',
                    3 => 'LAPTOP-HRO',
                    default => 'LAPTOP-SLS',
                };
                $hostname = sprintf('%s-%03d', $prefix, $i);
                $meshId = 'node//' . md5('mesh_' . $hostname);
                $isOnline = ($i % 4 !== 0); // 75% online, 25% offline

                $device = Device::updateOrCreate(
                    ['mesh_device_id' => $meshId],
                    [
                        'mesh_group_id' => $selectedGroup->mesh_group_id,
                        'hostname' => $hostname,
                        'os_name' => 'Microsoft Windows',
                        'os_version' => $osOptions[$i % count($osOptions)],
                        'ip_address' => '192.168.10.' . (10 + ($i % 240)),
                        'mac_address' => sprintf('00:50:56:%02X:%02X:%02X', ($i * 3) % 256, ($i * 7) % 256, ($i * 11) % 256),
                        'connection_status' => $isOnline ? 'online' : 'offline',
                        'last_seen_at' => $isOnline ? now()->subMinutes(rand(1, 15)) : now()->subHours(rand(2, 48)),
                        'last_synced_at' => now()->subMinutes(rand(1, 30)),
                    ]
                );

                // Attach to group
                $device->groups()->syncWithoutDetaching([$selectedGroup->id]);

                // Config State: Wallpaper
                DeviceConfigState::updateOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'wallpaper'],
                    [
                        'desired_config' => [
                            'wallpaper_id' => $standardWallpaper->id,
                            'name' => $standardWallpaper->name,
                            'sha256' => $standardWallpaper->sha256,
                        ],
                        'reported_config' => [
                            'current_wallpaper' => $isOnline ? $standardWallpaper->name : 'Windows Default',
                            'applied_sha256' => $isOnline ? $standardWallpaper->sha256 : 'default',
                            'is_user_modified' => ($i % 10 === 0),
                        ],
                        'last_verified_at' => now()->subMinutes(rand(10, 60)),
                        'sync_status' => ($i % 10 === 0) ? 'overridden_by_user' : ($isOnline ? 'in_sync' : 'pending_sync'),
                    ]
                );

                // Config State: Power Profile
                DeviceConfigState::updateOrCreate(
                    ['device_id' => $device->id, 'config_type' => 'power_profile'],
                    [
                        'desired_config' => $standardProfile->toConfigPayload(),
                        'reported_config' => $standardProfile->toConfigPayload(),
                        'last_verified_at' => now()->subMinutes(rand(10, 60)),
                        'sync_status' => $isOnline ? 'in_sync' : 'pending_sync',
                    ]
                );
            }
        } else {
            // Live MeshCentral server: sync real devices & groups
            app(\App\Services\InventoryService::class)->syncInventory($superAdmin->id);
        }

        // 6. Audit Log
        AuditLog::create([
            'user_id' => $superAdmin->id,
            'action' => 'system.initialized',
            'entity_type' => 'System',
            'entity_id' => null,
            'metadata' => [
                'event' => 'Initial database seed completed with standard policies',
                'driver' => config('meshcentral.driver'),
            ],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}
