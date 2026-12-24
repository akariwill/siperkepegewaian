<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalForwarding extends Model
{
    protected $fillable = ['proposal_id', 'destination_institution', 'forwarded_at', 'reference_number', 'handler_id', 'notes', 'document_path'];
    protected function casts(): array { return ['forwarded_at' => 'datetime']; }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handler_id'); }
}
