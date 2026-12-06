<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('software_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('version')->nullable();
            $table->text('description')->nullable();
            $table->string('category')->default('General'); // Browser, Utilities, Productivity, Communication, System
            $table->string('source_type')->default('winget'); // winget, url, installer_file, registry
            $table->string('package_id')->nullable(); // Winget Package ID or Registry match string
            $table->text('download_url')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('installer_type')->default('exe'); // exe, msi
            $table->string('install_args')->nullable();
            $table->string('uninstall_args')->nullable();
            $table->string('process_names')->nullable(); // comma-separated e.g. chrome,GoogleUpdate
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Seed some popular default enterprise software packages
        $now = now();
        $defaultPackages = [
            [
                'name' => 'Google Chrome',
                'version' => 'Latest',
                'description' => 'Web browser cepat, aman, dan standar industri dari Google.',
                'category' => 'Browser',
                'source_type' => 'winget',
                'package_id' => 'Google.Chrome',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => 'chrome,GoogleUpdate',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Mozilla Firefox',
                'version' => 'Latest',
                'description' => 'Browser web sumber terbuka yang mengutamakan privasi dan performa.',
                'category' => 'Browser',
                'source_type' => 'winget',
                'package_id' => 'Mozilla.Firefox',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => 'firefox',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Zoom Workplace',
                'version' => 'Latest',
                'description' => 'Aplikasi kolaborasi video conference dan meeting online.',
                'category' => 'Communication',
                'source_type' => 'winget',
                'package_id' => 'Zoom.Zoom',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => 'Zoom',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'AnyDesk',
                'version' => 'Latest',
                'description' => 'Aplikasi remote desktop cepat dan ringan untuk dukungan teknis.',
                'category' => 'Remote',
                'source_type' => 'winget',
                'package_id' => 'AnyDeskSoftwareGmbH.AnyDesk',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => 'AnyDesk',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => '7-Zip',
                'version' => 'Latest',
                'description' => 'Alat kompresi dan arsip file berkecepatan tinggi (ZIP, 7Z, RAR).',
                'category' => 'Utilities',
                'source_type' => 'winget',
                'package_id' => '7zip.7zip',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => '7zFM,7zG',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Notepad++',
                'version' => 'Latest',
                'description' => 'Editor teks dan kode sumber yang ringan dan kaya fitur.',
                'category' => 'Productivity',
                'source_type' => 'winget',
                'package_id' => 'Notepad++.Notepad++',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => 'notepad++',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'VLC Media Player',
                'version' => 'Latest',
                'description' => 'Pemutar multimedia serbaguna untuk semua format audio dan video.',
                'category' => 'Utilities',
                'source_type' => 'winget',
                'package_id' => 'VideoLAN.VLC',
                'installer_type' => 'exe',
                'install_args' => '--silent --accept-package-agreements --accept-source-agreements',
                'uninstall_args' => '--silent',
                'process_names' => 'vlc',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'MicroSIP',
                'version' => '3.22.20',
                'description' => 'Aplikasi softphone VoIP SIP open source untuk Windows.',
                'category' => 'Communication',
                'source_type' => 'url',
                'package_id' => 'MicroSIP.MicroSIP',
                'download_url' => 'https://www.microsip.org/download/MicroSIP-3.22.20.exe',
                'installer_type' => 'exe',
                'install_args' => '/S',
                'uninstall_args' => '/S',
                'process_names' => 'microsip',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($defaultPackages as $pkg) {
            DB::table('software_packages')->insert($pkg);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('software_packages');
    }
};

