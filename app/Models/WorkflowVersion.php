<?php

namespace App\Models;

use Database\Factories\WorkflowVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowVersion extends Model
{
    /** @use HasFactory<WorkflowVersionFactory> */
    use HasFactory;

    protected $fillable = ['workflow_definition_id', 'created_by', 'version_number', 'change_summary'];

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkflowTask::class)->orderBy('position');
    }

    public function workflowDefinition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class);
    }
}
