<?php

namespace App\Models;

use Database\Factories\EvaluationRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationRun extends Model
{
    /** @use HasFactory<EvaluationRunFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'evaluation_suite_id', 'execution_record_id', 'recorded_by', 'name', 'status', 'source', 'evaluated_at'];

    protected function casts(): array
    {
        return ['evaluated_at' => 'datetime'];
    }

    public function suite(): BelongsTo
    {
        return $this->belongsTo(EvaluationSuite::class, 'evaluation_suite_id');
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(ExecutionRecord::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(EvaluationResult::class);
    }
}
