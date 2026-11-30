<?php

namespace App\Models;

use Database\Factories\WorkflowTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowTask extends Model
{
    /** @use HasFactory<WorkflowTaskFactory> */
    use HasFactory;

    protected $fillable = ['workflow_version_id', 'agent_profile_id', 'name', 'description', 'position', 'stage', 'conditions'];

    protected function casts(): array
    {
        return ['conditions' => 'array'];
    }
}
