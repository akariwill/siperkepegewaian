<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuthorityAssignment extends Model
{
    protected $fillable = ['user_id', 'proposal_type_id', 'capacity', 'legal_basis', 'starts_at', 'ends_at', 'is_active'];
    protected function casts(): array { return ['starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function proposalType(): BelongsTo { return $this->belongsTo(ProposalType::class); }
    public function approvals(): HasMany { return $this->hasMany(Approval::class); }
    public function isCurrent(): bool { return $this->is_active && $this->starts_at->lte(today()) && ($this->ends_at === null || $this->ends_at->gte(today())); }
}
