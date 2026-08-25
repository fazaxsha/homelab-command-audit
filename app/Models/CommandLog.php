<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommandLog extends Model
{
    // ID di-set eksplisit (UUID) oleh collector
    public $incrementing = false;
    protected $keyType = 'string';

    protected $table = 'command_logs';

    protected $fillable = [
        'id', 'session_id', 'sequence', 'reasoning', 'command', 'status',
        'exit_code', 'stdout', 'stderr', 'risk_level', 'category',
        'learning_note', 'started_at', 'finished_at', 'source_msg_id', 'tool_call_id',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuditSession::class, 'session_id');
    }

    public function riskBadgeClass(): string
    {
        return match ($this->risk_level) {
            'dangerous' => 'bg-red-100 text-red-800 border-red-200',
            'moderate' => 'bg-amber-100 text-amber-800 border-amber-200',
            default => 'bg-gray-100 text-gray-600 border-gray-200',
        };
    }
}
