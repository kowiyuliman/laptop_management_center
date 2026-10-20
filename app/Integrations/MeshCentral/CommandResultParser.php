<?php

namespace App\Integrations\MeshCentral;

use App\Integrations\MeshCentral\DTOs\CommandExecutionResult;

class CommandResultParser
{
    /**
     * Extracts and validates JSON output from stdout, with resilience against banners or noise.
     */
    public static function parseJsonOutput(string $stdout): ?array
    {
        $stdout = trim($stdout);
        if (empty($stdout)) {
            return null;
        }

        // Direct JSON test
        $decoded = json_decode($stdout, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Extract substring between first '[' and last ']' (array payload)
        $firstBracket = strpos($stdout, '[');
        $lastBracket = strrpos($stdout, ']');
        if ($firstBracket !== false && $lastBracket !== false && $lastBracket > $firstBracket) {
            $candidate = substr($stdout, $firstBracket, $lastBracket - $firstBracket + 1);
            $decoded = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        // Extract substring between first '{' and last '}' (object payload)
        $firstBrace = strpos($stdout, '{');
        $lastBrace = strrpos($stdout, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $candidate = substr($stdout, $firstBrace, $lastBrace - $firstBrace + 1);
            $decoded = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    public static function sanitizeErrorMessage(?string $message, ?int $exitCode = null): string
    {
        $message = trim((string)$message);
        if (empty($message)) {
            return $exitCode !== null ? "Perintah remote gagal dengan kode exit {$exitCode}." : 'Perintah remote tidak menghasilkan output.';
        }

        // Clean out cmd.exe banner and shell prompt prefixes
        $cleaned = preg_replace('/Microsoft Windows \[Version [^\]]+\]\s*(\(c\)[^\r\n]*)?\s*/i', '', $message);
        $cleaned = preg_replace('/^[a-zA-Z]:\\\\[^>]*>\s*/m', '', $cleaned);
        $cleaned = trim($cleaned);
        if (!empty($cleaned)) {
            $message = $cleaned;
        }

        // Mask passwords, tokens, API keys
        $sanitized = preg_replace('/(password|token|secret|key)=([^\s&]+)/i', '$1=***MASKED***', $message);
        
        // Remove local drive paths with user folder info
        $sanitized = preg_replace('/[a-zA-Z]:\\\\Users\\\\[^\\\\]+\\\\/i', 'C:\\...\\', $sanitized);

        return trim(substr($sanitized, 0, 500)); // Cap length
    }
}

