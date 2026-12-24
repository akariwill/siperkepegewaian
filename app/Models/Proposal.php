<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proposal extends Model
{
    use HasFactory;
    protected $fillable = ['reference_number', 'employee_id', 'proposal_type_id', 'origin_work_unit_id', 'handler_id', 'status', 'subject', 'description', 'processing_note', 'result_summary', 'submitted_at', 'completed_at', 'created_by', 'updated_by'];
    protected function casts(): array { return ['status' => ProposalStatus::class, 'submitted_at' => 'datetime', 'completed_at' => 'datetime']; }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function proposalType(): BelongsTo { return $this->belongsTo(ProposalType::class); }
    public function originWorkUnit(): BelongsTo { return $this->belongsTo(WorkUnit::class, 'origin_work_unit_id'); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handler_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function updater(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
    public function leaveRequest(): HasOne { return $this->hasOne(LeaveRequest::class); }
    public function documents(): HasMany { return $this->hasMany(ProposalDocument::class); }
    public function histories(): HasMany { return $this->hasMany(ProposalStatusHistory::class)->latest(); }
    public function approvals(): HasMany { return $this->hasMany(Approval::class)->latest(); }
    public function letter(): HasOne { return $this->hasOne(Letter::class); }
    public function forwarding(): HasOne { return $this->hasOne(ProposalForwarding::class); }
    public function externalResult(): HasOne { return $this->hasOne(ProposalResult::class); }
}
