<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;
    protected $fillable = ['nip', 'name', 'employment_status', 'rank', 'position_id', 'work_unit_id', 'is_active'];
    protected function casts(): array { return ['employment_status' => EmploymentStatus::class, 'is_active' => 'boolean']; }
    public function scopeActive($query) { return $query->where('is_active', true); }
    public function scopeInactive($query) { return $query->where('is_active', false); }
    public function position(): BelongsTo { return $this->belongsTo(Position::class); }
    public function workUnit(): BelongsTo { return $this->belongsTo(WorkUnit::class); }
    public function user(): HasOne { return $this->hasOne(User::class); }
    public function proposals(): HasMany { return $this->hasMany(Proposal::class); }
    public function performanceAssessments(): HasMany { return $this->hasMany(PerformanceAssessment::class); }
    public function assessmentsGiven(): HasMany { return $this->hasMany(PerformanceAssessment::class, 'assessor_employee_id'); }
}
