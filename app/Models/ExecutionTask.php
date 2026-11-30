<?php

namespace App\Models;

use Database\Factories\ExecutionTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutionTask extends Model
{
    /** @use HasFactory<ExecutionTaskFactory> */
    use HasFactory;

    protected $fillable = ['execution_record_id', 'workflow_task_id', 'agent_profile_id', 'name', 'status', 'input_summary', 'output_summary', 'failure_summary', 'duration_ms', 'resource_usage'];

    protected function casts(): array
    {
        return ['resource_usage' => 'array'];
    }

    public function executionRecord(): BelongsTo
    {
        return $this->belongsTo(ExecutionRecord::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AgentProfile::class, 'agent_profile_id');
    }
}
