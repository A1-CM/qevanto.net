<?php

namespace App\Models;

use Database\Factories\EvaluationRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationRun extends Model
{
    /** @use HasFactory<EvaluationRunFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'evaluation_suite_id', 'execution_record_id', 'recorded_by', 'name', 'status', 'source', 'evaluated_at'];

    protected function casts(): array
    {
        return ['evaluated_at' => 'datetime'];
    }
}
