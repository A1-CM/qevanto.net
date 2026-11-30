<?php

namespace App\Models;

use Database\Factories\AgentVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentVersion extends Model
{
    /** @use HasFactory<AgentVersionFactory> */
    use HasFactory;

    protected $fillable = ['agent_profile_id', 'created_by', 'version_number', 'configuration', 'change_summary'];

    protected function casts(): array
    {
        return ['configuration' => 'array'];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AgentProfile::class, 'agent_profile_id');
    }
}
