<?php

namespace App\Models;

use Database\Factories\ExecutionRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExecutionRecord extends Model
{
    /** @use HasFactory<ExecutionRecordFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'workflow_version_id', 'recorded_by', 'name', 'external_id', 'source', 'status', 'started_at', 'ended_at', 'metadata'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'metadata' => 'array'];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ExecutionTask::class);
    }
}
