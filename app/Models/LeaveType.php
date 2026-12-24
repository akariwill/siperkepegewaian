<?php

namespace App\Models;

use App\Enums\DayBasis;
use App\Enums\EmploymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    use HasFactory;
    protected $fillable = ['code', 'name', 'employment_status', 'max_days', 'day_basis', 'notes', 'is_active'];
    protected function casts(): array { return ['employment_status' => EmploymentStatus::class, 'day_basis' => DayBasis::class, 'is_active' => 'boolean']; }
    public function leaveRequests(): HasMany { return $this->hasMany(LeaveRequest::class); }
}
