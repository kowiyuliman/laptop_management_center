<?php

namespace App\Integrations\MeshCentral\DTOs;

class CommandExecutionResult
{
    public function __construct(
        public bool $success,
        public int $exitCode,
        public string $stdout = '',
        public string $stderr = '',
        public ?array $parsedJson = null,
        public ?string $errorMessage = null,
        public int $executionTimeMs = 0
    ) {}

    public static function successful(string $stdout, ?array $parsedJson = null, int $timeMs = 0): self
    {
        return new self(
            success: true,
            exitCode: 0,
            stdout: $stdout,
            parsedJson: $parsedJson,
            executionTimeMs: $timeMs
        );
    }

    public static function failed(string $error, int $exitCode = 1, string $stderr = '', int $timeMs = 0): self
    {
        return new self(
            success: false,
            exitCode: $exitCode,
            stderr: $stderr,
            errorMessage: $error,
            executionTimeMs: $timeMs
        );
    }
}

