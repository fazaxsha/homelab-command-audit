<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi Telegram untuk command berbahaya.
 * Dipakai oleh daemon audit:live-sync — kirim alert real-time
 * tiap kali Hermes menjalankan command dengan risk_level = dangerous.
 *
 * Bot: @grafamabot (sama dengan alert Grafana).
 */
class TelegramNotifier
{
    public static function enabled(): bool
    {
        return (bool) env('TELEGRAM_DANGEROUS_ALERTS', false)
            && !empty(env('TELEGRAM_BOT_TOKEN'))
            && !empty(env('TELEGRAM_CHAT_ID'));
    }

    /**
     * Kirim pesan HTML ke chat yang dikonfigurasi. Return true jika sukses.
     */
    public static function send(string $textHtml): bool
    {
        if (!self::enabled()) {
            return false;
        }

        try {
            $response = Http::timeout(10)->post(
                'https://api.telegram.org/bot' . env('TELEGRAM_BOT_TOKEN') . '/sendMessage',
                [
                    'chat_id'                  => env('TELEGRAM_CHAT_ID'),
                    'text'                     => $textHtml,
                    'parse_mode'               => 'HTML',
                    'disable_web_page_preview' => true,
                ]
            );
            return $response->ok();
        } catch (\Throwable $e) {
            Log::warning('Telegram alert gagal: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Format alert untuk command dangerous.
     * $event: ['content', 'category', 'session_id', 'event_at']
     */
    public static function dangerousCommand(array $event): bool
    {
        $command  = htmlspecialchars(mb_substr($event['content'] ?? '', 0, 300), ENT_QUOTES);
        $session  = htmlspecialchars($event['session_id'] ?? '-', ENT_QUOTES);
        $category = htmlspecialchars($event['category'] ?? 'general', ENT_QUOTES);
        $when     = $event['event_at'] ?? now()->format('Y-m-d H:i:s');

        $text = "🚨 <b>Command Berbahaya Terdeteksi</b>\n\n"
            . "<code>{$command}</code>\n\n"
            . "Kategori: {$category}\n"
            . "Session: <code>{$session}</code>\n"
            . "Waktu: {$when}\n\n"
            . '<a href="https://log.fagamby.cyou/live">Lihat Live Feed</a>';

        return self::send($text);
    }
}
