<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('mesh_group_id')->nullable()->index();
            $table->string('source')->default('meshcentral'); // meshcentral, custom
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('mesh_device_id')->unique();
            $table->string('mesh_group_id')->nullable()->index();
            $table->string('hostname')->index();
            $table->string('os_name')->nullable();
            $table->string('os_version')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('connection_status')->default('unknown')->index(); // online, offline, unknown
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('device_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignId('device_group_id')->constrained('device_groups')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['device_id', 'device_group_id']);
        });

        Schema::create('wallpapers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('mime_type')->default('image/jpeg');
            $table->unsignedBigInteger('file_size');
            $table->string('sha256', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('power_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('ac_screen_timeout')->default(15); // minutes (0 = never)
            $table->unsignedInteger('ac_sleep_timeout')->default(30);
            $table->unsignedInteger('dc_screen_timeout')->default(5);
            $table->unsignedInteger('dc_sleep_timeout')->default(15);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('deployments', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('type'); // wallpaper, power_profile
            $table->string('status')->default('draft')->index(); // draft, approved, queued, running, succeeded, partial, failed
            $table->string('target_type')->default('all'); // all, group, devices
            $table->foreignId('wallpaper_id')->nullable()->constrained('wallpapers')->nullOnDelete();
            $table->foreignId('power_profile_id')->nullable()->constrained('power_profiles')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deployment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deployment_id')->constrained('deployments')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->string('status')->default('pending')->index(); // pending, running, succeeded, failed, offline
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('last_error_code')->nullable();
            $table->text('last_error_message')->nullable();
            $table->timestamps();

            $table->unique(['deployment_id', 'device_id']);
        });

        Schema::create('deployment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deployment_item_id')->constrained('deployment_items')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('result')->index(); // succeeded, failed, timeout
            $table->integer('exit_code')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->text('result_summary')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('device_config_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->string('config_type'); // wallpaper, power_profile
            $table->json('desired_config')->nullable();
            $table->json('reported_config')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->string('sync_status')->default('pending_sync')->index(); // in_sync, pending_sync, mismatch, overridden_by_user, overridden_by_policy
            $table->timestamps();

            $table->unique(['device_id', 'config_type']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action')->index();
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('integration_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('integration')->default('meshcentral')->index();
            $table->string('status')->default('running')->index(); // running, succeeded, failed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('records_processed')->default(0);
            $table->text('error_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_sync_runs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('device_config_states');
        Schema::dropIfExists('deployment_attempts');
        Schema::dropIfExists('deployment_items');
        Schema::dropIfExists('deployments');
        Schema::dropIfExists('power_profiles');
        Schema::dropIfExists('wallpapers');
        Schema::dropIfExists('device_group_members');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('device_groups');
    }
};
