<?php

namespace App\Models;

use Database\Factories\EvaluationResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationResult extends Model
{
    /** @use HasFactory<EvaluationResultFactory> */
    use HasFactory;

    protected $fillable = ['evaluation_run_id', 'evaluation_case_id', 'agent_profile_id', 'agent_version_id', 'score', 'outcome', 'notes', 'criterion_results'];

    protected function casts(): array
    {
        return ['score' => 'decimal:3', 'criterion_results' => 'array'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(EvaluationRun::class, 'evaluation_run_id');
    }

    public function evaluationCase(): BelongsTo
    {
        return $this->belongsTo(EvaluationCase::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AgentProfile::class, 'agent_profile_id');
    }

    public function agentVersion(): BelongsTo
    {
        return $this->belongsTo(AgentVersion::class, 'agent_version_id');
    }
}
