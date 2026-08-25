<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditSession extends Model
{
    // ID di-set eksplisit dari session ID Hermes (format: YYYYMMDD_HHMMSS_xxxx)
    public $incrementing = false;
    protected $keyType = 'string';

    protected $table = 'audit_sessions';

    protected $fillable = ['id', 'title', 'host', 'started_at', 'ended_at', 'status', 'source_msg_id'];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function commandLogs(): HasMany
    {
        return $this->hasMany(CommandLog::class, 'session_id')->orderBy('sequence');
    }

    public function displayTitle(): string
    {
        if (!empty($this->title)) {
            return $this->title;
        }
        $first = $this->commandLogs()->first();
        return $first ? \Illuminate\Support\Str::limit($first->command, 60) : '(session kosong)';
    }
}
