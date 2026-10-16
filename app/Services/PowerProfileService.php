<?php

namespace App\Services;

use App\Models\PowerProfile;

class PowerProfileService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function createProfile(array $data, ?int $userId = null): PowerProfile
    {
        $profile = PowerProfile::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'ac_screen_timeout' => (int)$data['ac_screen_timeout'],
            'ac_sleep_timeout' => (int)$data['ac_sleep_timeout'],
            'dc_screen_timeout' => (int)$data['dc_screen_timeout'],
            'dc_sleep_timeout' => (int)$data['dc_sleep_timeout'],
            'is_active' => true,
            'created_by' => $userId,
        ]);

        $this->auditService->log(
            action: 'power_profile.created',
            entityType: 'PowerProfile',
            entityId: $profile->id,
            metadata: $profile->toConfigPayload(),
            userId: $userId
        );

        return $profile;
    }

    public function updateProfile(int $id, array $data, ?int $userId = null): PowerProfile
    {
        $profile = PowerProfile::findOrFail($id);
        $profile->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'ac_screen_timeout' => (int)$data['ac_screen_timeout'],
            'ac_sleep_timeout' => (int)$data['ac_sleep_timeout'],
            'dc_screen_timeout' => (int)$data['dc_screen_timeout'],
            'dc_sleep_timeout' => (int)$data['dc_sleep_timeout'],
        ]);

        $this->auditService->log(
            action: 'power_profile.updated',
            entityType: 'PowerProfile',
            entityId: $profile->id,
            metadata: $profile->toConfigPayload(),
            userId: $userId
        );

        return $profile;
    }

    public function duplicateProfile(int $id, ?int $userId = null): PowerProfile
    {
        $original = PowerProfile::findOrFail($id);
        $clone = $original->replicate();
        $clone->name = $original->name . ' (Copy)';
        $clone->created_by = $userId;
        $clone->save();

        $this->auditService->log(
            action: 'power_profile.duplicated',
            entityType: 'PowerProfile',
            entityId: $clone->id,
            metadata: ['original_id' => $original->id],
            userId: $userId
        );

        return $clone;
    }

    public function deleteProfile(int $id, ?int $userId = null): bool
    {
        $profile = PowerProfile::findOrFail($id);
        $profile->delete();

        $this->auditService->log(
            action: 'power_profile.deleted',
            entityType: 'PowerProfile',
            entityId: $id,
            metadata: ['name' => $profile->name],
            userId: $userId
        );

        return true;
    }
}

