<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    protected $fillable = ['proposal_id', 'authority_assignment_id', 'decided_by', 'official_name', 'official_position', 'capacity', 'legal_basis', 'decision', 'note', 'approval_document_path', 'decided_at'];
    protected function casts(): array { return ['decision' => ApprovalDecision::class, 'decided_at' => 'datetime']; }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function authorityAssignment(): BelongsTo { return $this->belongsTo(AuthorityAssignment::class); }
    public function decisionMaker(): BelongsTo { return $this->belongsTo(User::class, 'decided_by'); }
}
