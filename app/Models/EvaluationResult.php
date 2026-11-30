<?php

namespace App\Models;

use Database\Factories\EvaluationResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationResult extends Model
{
    /** @use HasFactory<EvaluationResultFactory> */
    use HasFactory;

    protected $fillable = ['evaluation_run_id', 'evaluation_case_id', 'agent_profile_id', 'score', 'outcome', 'notes', 'criterion_results'];

    protected function casts(): array
    {
        return ['score' => 'decimal:3', 'criterion_results' => 'array'];
    }
}
