<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalResult extends Model
{
    protected $fillable = ['proposal_id', 'result_status', 'result_date', 'reference_number', 'notes', 'document_path', 'recorded_by'];
    protected function casts(): array { return ['result_date' => 'date']; }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
