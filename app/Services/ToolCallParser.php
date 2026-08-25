<?php

namespace App\Services;

/**
 * Parser JSON tool_calls dari pesan assistant Hermes.
 */
class ToolCallParser
{
    /**
     * @return array<int, array{id: ?string, name: string, command: string}>
     */
    public static function parse(?string $json): array
    {
        $out = [];
        if (!$json) return $out;
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) return $out;

        foreach ($decoded as $tc) {
            $fn = $tc['function'] ?? null;
            if (!$fn) continue;
            $args = json_decode($fn['arguments'] ?? '{}', true) ?: [];
            $out[] = [
                'id' => $tc['id'] ?? $tc['call_id'] ?? null,
                'name' => $fn['name'] ?? '',
                'command' => $args['command'] ?? '',
            ];
        }
        return $out;
    }
}
