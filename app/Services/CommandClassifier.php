<?php

namespace App\Services;

/**
 * Klasifikasi risiko & kategori command — dipakai bersama oleh
 * ETL batch dan live sync agar penilaian selalu konsisten.
 */
class CommandClassifier
{
    private static array $dangerous = [
        'rm -rf /', 'rm -rf ~', 'rm -rf *', 'mkfs', 'dd if=', ':(){', 'chmod -R 777',
        'iptables -F', 'shutdown', 'reboot', 'halt', 'drop database', 'truncate table',
        'docker system prune', 'docker volume rm', 'git push --force', 'git reset --hard',
        '> /dev/sda',
    ];

    private static array $moderate = [
        'sudo ', 'docker rm', 'docker rmi', 'docker stop', 'docker restart', 'docker kill',
        'systemctl stop', 'systemctl restart', 'systemctl disable', 'kill ', 'killall',
        'chown', 'chmod', 'userdel', 'passwd', 'service ', 'iptables', 'ufw ',
        'kubectl delete', 'helm uninstall', 'apt remove', 'apt purge',
    ];

    private static array $categories = [
        'docker'      => ['docker ', 'docker-compose', 'compose up', 'compose down'],
        'kubernetes'  => ['kubectl ', 'k3s ', 'helm ', 'k9s'],
        'git'         => ['git ', 'gh '],
        'network'     => ['curl ', 'dig ', 'nslookup', 'ss -', 'netstat', 'iptables', 'ufw ', 'ping ', 'traceroute', 'tailscale', 'ssh ', 'scp '],
        'system'      => ['systemctl', 'apt ', 'apt-get', 'dpkg', 'service ', 'journalctl', 'dmesg', 'uname', 'free ', 'df ', 'du '],
        'database'    => ['sqlite3', 'mysql', 'mariadb', 'psql', 'artisan migrate', 'artisan tinker'],
        'laravel'     => ['artisan', 'composer ', 'php -', 'php '],
        'files'       => ['ls ', 'cat ', 'find ', 'grep ', 'mkdir', 'cp ', 'mv ', 'rm ', 'chmod', 'chown', 'tar ', 'unzip', 'zip '],
        'python'      => ['python', 'pip '],
        'monitoring'  => ['prometheus', 'grafana', 'node_exporter', 'uptime', 'top', 'htop'],
    ];

    public static function assessRisk(string $command): string
    {
        $lower = strtolower($command);

        // curl/wget piped ke shell = selalu dangerous
        if (preg_match('/(curl|wget)\s+[^|]*\|\s*(sudo\s+)?(ba)?sh/i', $lower)) {
            return 'dangerous';
        }

        foreach (self::$dangerous as $pattern) {
            if (str_contains($lower, strtolower($pattern))) return 'dangerous';
        }

        foreach (self::$moderate as $pattern) {
            if (str_contains($lower, strtolower($pattern))) return 'moderate';
        }

        return 'safe';
    }

    public static function categorize(string $command): string
    {
        $lower = strtolower($command);
        foreach (self::$categories as $cat => $keywords) {
            foreach ($keywords as $kw) {
                if (str_starts_with($lower, $kw) || str_contains($lower, ' ' . $kw) || str_contains($lower, '&& ' . $kw) || str_contains($lower, '| ' . $kw)) {
                    return $cat;
                }
            }
        }
        return 'general';
    }
}
