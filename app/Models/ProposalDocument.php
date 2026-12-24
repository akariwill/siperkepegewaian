<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalDocument extends Model
{
    protected $fillable = ['proposal_id', 'proposal_requirement_id', 'label', 'description', 'original_name', 'path', 'mime_type', 'size', 'version', 'verification_status', 'verification_note', 'uploaded_by', 'verified_by', 'verified_at'];
    protected function casts(): array { return ['verification_status' => VerificationStatus::class, 'verified_at' => 'datetime']; }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function requirement(): BelongsTo { return $this->belongsTo(ProposalRequirement::class, 'proposal_requirement_id'); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
}
