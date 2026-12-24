<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = ['proposal_id', 'leave_type_id', 'start_date', 'end_date', 'duration_days', 'reason', 'address_during_leave'];
    protected function casts(): array { return ['start_date' => 'date', 'end_date' => 'date']; }
    public function proposal(): BelongsTo { return $this->belongsTo(Proposal::class); }
    public function leaveType(): BelongsTo { return $this->belongsTo(LeaveType::class); }
}
