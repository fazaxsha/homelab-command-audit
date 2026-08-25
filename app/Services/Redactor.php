<?php

namespace App\Services;

/**
 * Redaksi kredensial — dipakai bersama oleh ETL batch (CollectCommands)
 * dan live sync (LiveSync). Semua teks WAJIB lewat sini sebelum masuk Audit DB.
 */
class Redactor
{
    private static array $patterns = [
        '/(-p|--password|password|passwd)\s*[=:]\s*\S+/i' => '$1=[REDACTED]',
        // Variabel shell berisi password (TESTPWD='...', MYPWD=..., dll)
        '/\b\w*PWD\w*\s*=\s*(?:\'[^\']*\'|"[^"]*"|\S+)/i' => '[REDACTED_ASSIGN]',
        '/(-P|--pwd)\s+\S+/' => '$1 [REDACTED]',
        '/(token|api[_-]?key|secret|bearer)\s*[=:]\s*[\w.\-]{12,}/i' => '$1=[REDACTED]',
        '/(Authorization:\s*Bearer\s+)\S+/i' => '$1[REDACTED]',
        '/eyJ[\w\-]{10,}\.[\w\-]{10,}\.[\w\-]{10,}/' => '[REDACTED_JWT]',
        '/ghp_[\w]{20,}|glpat-[\w\-]{15,}|sk-[\w]{20,}/' => '[REDACTED_TOKEN]',
        '/xox[baprs]-[\w\-]{10,}/' => '[REDACTED_TOKEN]',
        '/AKIA[\w]{16}/' => '[REDACTED_AWS_KEY]',
        '/-----BEGIN [\w ]*PRIVATE KEY-----/' => '[REDACTED_PRIVATE_KEY]',
    ];

    public static function redact(string $text): string
    {
        foreach (self::$patterns as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }
        return $text;
    }
}
