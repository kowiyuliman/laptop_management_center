<?php

namespace App\DTOs;

class DeploymentRequest
{
    public function __construct(
        public string $type, // 'wallpaper' or 'power_profile'
        public ?string $title = null,
        public string $targetType = 'all', // 'all', 'room', 'group', 'devices'
        public ?string $targetRoomNumber = null,
        public array $targetRoomNumbers = [],
        public array $targetGroupIds = [],
        public array $targetDeviceIds = [],
        public ?int $wallpaperId = null,
        public ?int $powerProfileId = null,
        public ?array $payload = null,
        public ?int $userId = null,
        public bool $autoApprove = true
    ) {}
}

