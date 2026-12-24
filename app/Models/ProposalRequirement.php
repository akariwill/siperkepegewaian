<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProposalRequirement extends Model
{
    protected $fillable = ['proposal_type_id', 'name', 'description', 'allowed_extensions', 'max_kb', 'is_required', 'requires_performance', 'performance_years', 'sort_order', 'is_active'];
    protected function casts(): array { return ['is_required' => 'boolean', 'requires_performance' => 'boolean', 'is_active' => 'boolean']; }
    public function proposalType(): BelongsTo { return $this->belongsTo(ProposalType::class); }
    public function documents(): HasMany { return $this->hasMany(ProposalDocument::class); }
}
