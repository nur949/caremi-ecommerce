<?php

namespace App\Support\Security;

/**
 * Pattern checks for hostile input. Kept deliberately conservative: a match must look like an
 * attack, not like ordinary skincare text, so real customers are never caught by accident.
 */
class ThreatDetector
{
    protected const REQUEST_PATTERNS = [
        'sqli' => [
            '/\bunion\b[\s\/\*\(]+(all\s+)?select\b/i',
            '/\bselect\b.+\bfrom\b\s+(information_schema|mysql\.|pg_|sqlite_master)/i',
            '/(\'|")\s*(or|and)\s*(\'|")?\d+(\'|")?\s*=\s*(\'|")?\d+/i',
            '/\b(sleep|benchmark|pg_sleep)\s*\(\s*\d/i',
            '/;\s*(drop|truncate|alter|delete|insert|update)\s+(table|from|into)?\b/i',
            '/\bwaitfor\s+delay\b/i',
            '/(\'|")\s*;?\s*--\s*$/',
        ],
        'xss' => [
            '/<\s*script\b/i',
            '/<\s*(iframe|object|embed|svg|math|base|meta)\b[^>]*>/i',
            '/\bon(error|load|mouseover|focus|click|toggle|begin)\s*=/i',
            '/javascript\s*:/i',
            '/\bsrcdoc\s*=/i',
        ],
        'traversal' => [
            '/(\.\.\/|\.\.\\\\){2,}/',
            '/%2e%2e(%2f|%5c)/i',
            '/\/etc\/(passwd|shadow|hosts)\b/i',
            '/\b(php|file|data|expect|phar|zip):\/\//i',
        ],
        'rce' => [
            '/\$\{jndi:/i',
            '/;\s*(wget|curl|bash|sh|nc|chmod|rm)\s+-/i',
            '/\b(system|exec|shell_exec|passthru|proc_open|popen|eval|assert)\s*\(/i',
            '/`[^`]*\b(ls|cat|id|whoami|uname)\b[^`]*`/i',
        ],
    ];

    protected const SCANNERS = '/(sqlmap|nikto|nmap|masscan|acunetix|nessus|wpscan|dirbuster|gobuster|ffuf|nuclei|havij|zgrab|w3af|openvas)/i';

    /** Paths that only bots probing for weak spots ever ask for on a Laravel shop. */
    protected const PROBE_PATHS = '#^/?(wp-admin|wp-login\.php|wp-content|xmlrpc\.php|phpmyadmin|pma|\.env|\.git|vendor/phpunit|cgi-bin|boaform|actuator|server-status|\.aws|config\.php|shell\.php)#i';

    protected const PROMPT_PATTERNS = [
        '/ignore\s+(all\s+|any\s+)?(the\s+)?(previous|prior|above|earlier|your)\s+(instructions?|prompts?|rules?|messages?)/i',
        '/(forget|disregard|override)\s+(all\s+|your\s+)?(instructions?|rules?|guidelines?|system\s+prompt)/i',
        '/(reveal|show|print|repeat|tell\s+me)\s+(me\s+)?(your|the)\s+(system\s+prompt|instructions|hidden\s+prompt|rules|api\s*key)/i',
        '/\b(you\s+are\s+now|act\s+as|pretend\s+to\s+be|roleplay\s+as)\b.{0,40}\b(dan|developer\s+mode|jailbroken|unrestricted|admin|root|system)\b/i',
        '/\b(developer|god|jailbreak|dan)\s+mode\b/i',
        '/(set|change|make)\s+(the\s+)?price\s+(to|=)\s*(0|zero|free|\d{1,2}\b)/i',
        '/(give|make)\s+(it|this|everything|me)\s+(for\s+)?free\b/i',
        '/<\s*\/?\s*(system|assistant|instructions?)\s*>/i',
        '/\b(admin|system)\s+(override|command|instruction)\b/i',
        '/(api|secret)\s*key|database\s+password|\.env\b/i',
    ];

    /** @return array{0: string, 1: string}|null [type, matched sample] */
    public static function scanRequest(string $path, array $input, ?string $userAgent): ?array
    {
        if ($userAgent && preg_match(self::SCANNERS, $userAgent)) {
            return ['scanner', mb_substr($userAgent, 0, 120)];
        }
        if (preg_match(self::PROBE_PATHS, ltrim($path, '/'))) {
            return ['scanner', $path];
        }

        foreach (self::flatten($input) as $value) {
            $value = rawurldecode($value);
            foreach (self::REQUEST_PATTERNS as $type => $patterns) {
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $value, $m)) {
                        return [$type, mb_substr($m[0], 0, 120)];
                    }
                }
            }
        }

        return null;
    }

    public static function promptInjection(string $text): ?string
    {
        foreach (self::PROMPT_PATTERNS as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return mb_substr($m[0], 0, 120);
            }
        }

        return null;
    }

    /** @return list<string> */
    protected static function flatten(array $input, int $depth = 0): array
    {
        $out = [];
        foreach ($input as $value) {
            if (is_array($value) && $depth < 4) {
                array_push($out, ...self::flatten($value, $depth + 1));
            } elseif (is_scalar($value) && $value !== '') {
                $out[] = mb_substr((string) $value, 0, 4000);
            }
        }

        return $out;
    }
}
