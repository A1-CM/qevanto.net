<?php

namespace App\Models;

use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Issue extends Model
{
    /** @use HasFactory<IssueFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'execution_task_id', 'evaluation_result_id', 'assigned_to', 'title', 'description', 'severity', 'status', 'follow_up'];
}
