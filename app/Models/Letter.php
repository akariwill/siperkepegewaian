<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    protected $fillable = ['proposal_id', 'number', 'letter_date', 'letter_type', 'subject', 'body', 'status', 'final_file_path', 'prepared_by', 'finalized_by', 'authority_assignment_id', 'signer_name', 'signer_position', 'signer_capacity', 'signer_legal_basis', 'finalized_at'];
    protected function casts(): array { return ['status' => LetterStatus::class, 'letter_date' => 'date', 'finalized_at' => 'datetime']; }
    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(LetterDocumentVersion::class); }
    public function latestVersion(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(LetterDocumentVersion::class)->ofMany(['version'=>'max'], fn ($query) => $query->whereIn('kind', ['generated','edited','final'])); }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function preparer(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by'); }
    public function finalizer(): BelongsTo { return $this->belongsTo(User::class, 'finalized_by'); }
    public function authorityAssignment(): BelongsTo { return $this->belongsTo(AuthorityAssignment::class); }
}
