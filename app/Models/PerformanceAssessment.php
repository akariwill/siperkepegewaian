<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceAssessment extends Model
{
    use HasFactory;
    protected $fillable = ['employee_id', 'assessor_employee_id', 'assessor_name', 'assessment_year', 'assessment_date', 'score', 'predicate', 'position_snapshot', 'work_unit_snapshot', 'document_path', 'status', 'recorded_by', 'notes'];
    protected function casts(): array { return ['assessment_year' => 'integer', 'assessment_date' => 'date', 'score' => 'decimal:2']; }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function assessor(): BelongsTo { return $this->belongsTo(Employee::class, 'assessor_employee_id'); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
