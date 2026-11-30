<?php

namespace App\Models;

use Database\Factories\EvaluationCaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationCase extends Model
{
    /** @use HasFactory<EvaluationCaseFactory> */
    use HasFactory;

    protected $fillable = ['evaluation_suite_id', 'name', 'objective', 'expected_output', 'criteria', 'category'];

    protected function casts(): array
    {
        return ['criteria' => 'array'];
    }

    public function suite(): BelongsTo
    {
        return $this->belongsTo(EvaluationSuite::class, 'evaluation_suite_id');
    }
}
