<?php

namespace App\Models;

use Database\Factories\WorkflowTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WorkflowTask extends Model
{
    /** @use HasFactory<WorkflowTaskFactory> */
    use HasFactory;

    protected $fillable = ['workflow_version_id', 'agent_profile_id', 'name', 'description', 'position', 'stage', 'conditions'];

    protected function casts(): array
    {
        return ['conditions' => 'array'];
    }

    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'workflow_dependencies', 'task_id', 'depends_on_task_id')->withPivot('condition');
    }

    public function workflowVersion(): BelongsTo
    {
        return $this->belongsTo(WorkflowVersion::class);
    }
}
