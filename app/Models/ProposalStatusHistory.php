<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalStatusHistory extends Model
{
    protected $fillable = ['proposal_id', 'from_status', 'to_status', 'note', 'changed_by', 'actor_role', 'actor_position', 'actor_capacity', 'legal_basis', 'authority_assignment_id'];
    protected function casts(): array { return ['from_status' => ProposalStatus::class, 'to_status' => ProposalStatus::class]; }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
    public function authorityAssignment(): BelongsTo { return $this->belongsTo(AuthorityAssignment::class); }
}
