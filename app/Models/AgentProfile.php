<?php

namespace App\Models;

use Database\Factories\AgentProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentProfile extends Model
{
    /** @use HasFactory<AgentProfileFactory> */
    use HasFactory;

    protected $fillable = ['workspace_id', 'created_by', 'name', 'slug', 'category', 'responsibility', 'description', 'status', 'capabilities', 'metadata'];

    protected function casts(): array
    {
        return ['capabilities' => 'array', 'metadata' => 'array'];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AgentVersion::class)->latest('version_number');
    }

    public function workflowTasks(): HasMany
    {
        return $this->hasMany(WorkflowTask::class, 'agent_profile_id');
    }
}
