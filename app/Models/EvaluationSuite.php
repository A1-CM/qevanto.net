<?php

namespace App\Models;

use Database\Factories\EvaluationSuiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationSuite extends Model
{
    /** @use HasFactory<EvaluationSuiteFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'created_by', 'name', 'description', 'category'];

    public function cases(): HasMany
    {
        return $this->hasMany(EvaluationCase::class);
    }
}
