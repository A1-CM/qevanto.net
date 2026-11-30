<?php

namespace App\Models;

use Database\Factories\WorkflowDependencyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowDependency extends Model
{
    /** @use HasFactory<WorkflowDependencyFactory> */
    use HasFactory;

    protected $fillable = ['workflow_version_id', 'task_id', 'depends_on_task_id', 'condition'];
}
