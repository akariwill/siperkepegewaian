<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProposalType extends Model
{
    use HasFactory;
    protected $fillable = ['code', 'name', 'description', 'requires_approval', 'requires_letter', 'requires_forwarding', 'requires_external_result', 'is_leave', 'is_active'];
    protected function casts(): array { return ['requires_approval' => 'boolean', 'requires_letter' => 'boolean', 'requires_forwarding' => 'boolean', 'requires_external_result' => 'boolean', 'is_leave' => 'boolean', 'is_active' => 'boolean']; }
    public function requirements(): HasMany { return $this->hasMany(ProposalRequirement::class)->orderBy('sort_order'); }
    public function proposals(): HasMany { return $this->hasMany(Proposal::class); }
}
