<?php

namespace App\Support;

/**
 * SSRF & URL Safety Validator for user-supplied endpoints (Custom AI Base URL, Webhooks).
 */
class UrlSafetyGuard
{
    /**
     * Validate that a user-supplied URL uses http/https and never targets cloud metadata or unsafe internal ranges in production.
     */
    public static function isSafeOutboundUrl(string $url, bool $allowLocalDev = true): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '') {
            return false;
        }

        // Always block cloud instance metadata endpoints across all environments
        $blockedHosts = [
            '169.254.169.254',
            'metadata.google.internal',
            'metadata',
            'fd00:ec2::254',
            '0.0.0.0',
        ];
        if (in_array($host, $blockedHosts, true) || str_starts_with($host, '169.254.')) {
            return false;
        }

        $isLocalEnv = app()->environment(['local', 'testing']);
        if ($allowLocalDev && $isLocalEnv) {
            return true;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) !== false;
        }

        return true;
    }
}
