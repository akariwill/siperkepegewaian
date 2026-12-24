<?php

namespace Tests\Feature;

use App\Enums\DayBasis;
use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\PerformanceAssessment;
use App\Models\ProposalType;
use App\Models\User;
use App\Services\LeaveDurationService;
use App\Services\ProposalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LeaveAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_working_day_leave_excludes_weekends_and_registered_holidays(): void
    {
        $type = LeaveType::factory()->create([
            'day_basis' => DayBasis::Working,
            'max_days' => 12,
        ]);

        Holiday::query()->create([
            'holiday_date' => '2024-01-01',
            'name' => 'Libur',
        ]);

        $this->assertSame(
            4,
            app(LeaveDurationService::class)->calculate(
                $type,
                '2024-01-01',
                '2024-01-05'
            )
        );
    }

    public function test_overlapping_leave_request_is_rejected(): void
    {
        $employee = Employee::factory()->create([
            'employment_status' => EmploymentStatus::Pns,
        ]);

        $user = User::factory()
            ->withRole(UserRole::Pegawai)
            ->create([
                'employee_id' => $employee->id,
            ]);

        $type = ProposalType::factory()->create([
            'is_leave' => true,
            'requires_approval' => true,
        ]);

        $leaveType = LeaveType::factory()->create([
            'employment_status' => EmploymentStatus::Pns,
            'day_basis' => DayBasis::Calendar,
        ]);

        $service = app(ProposalWorkflowService::class);

        $first = $service->create($user, [
            'proposal_type_id' => $type->id,
            'subject' => 'Cuti pertama',
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-09-10',
            'end_date' => '2026-09-12',
            'reason' => 'Keperluan keluarga',
        ]);

        $service->submit($first, $user);

        $this->expectException(ValidationException::class);

        $service->create($user, [
            'proposal_type_id' => $type->id,
            'subject' => 'Cuti kedua',
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-09-11',
            'end_date' => '2026-09-13',
            'reason' => 'Keperluan lain',
        ]);
    }

    public function test_maternity_leave_end_date_is_three_calendar_months_minus_one_day(): void
    {
        $type = LeaveType::factory()->create([
            'code' => 'PNS-MELAHIRKAN',
            'name' => 'Cuti Melahirkan',
            'max_days' => null,
            'day_basis' => DayBasis::Calendar,
        ]);

        $endDate = app(LeaveDurationService::class)->resolveEndDate(
            $type,
            '2026-10-05',
            '2026-10-20'
        );

        $this->assertSame('2027-01-04', $endDate);
    }

    public function test_big_leave_accepts_exactly_three_calendar_months(): void
    {
        $type = LeaveType::factory()->create([
            'code' => 'PNS-BESAR',
            'name' => 'Cuti Besar',
            'max_days' => null,
            'day_basis' => DayBasis::Calendar,
        ]);

        $duration = app(LeaveDurationService::class)->calculate(
            $type,
            '2026-10-20',
            '2027-01-19'
        );

        $this->assertSame(92, $duration);
    }

    public function test_important_reason_leave_rejects_more_than_one_calendar_month(): void
    {
        $type = LeaveType::factory()->create([
            'code' => 'PNS-ALASAN-PENTING',
            'name' => 'Cuti Karena Alasan Penting',
            'max_days' => null,
            'day_basis' => DayBasis::Calendar,
        ]);

        $this->expectException(ValidationException::class);

        app(LeaveDurationService::class)->calculate(
            $type,
            '2026-10-20',
            '2026-11-20'
        );
    }

    public function test_cltn_rejects_more_than_three_calendar_years(): void
    {
        $type = LeaveType::factory()->create([
            'code' => 'PNS-CLTN',
            'name' => 'Cuti di Luar Tanggungan Negara',
            'max_days' => null,
            'day_basis' => DayBasis::Calendar,
        ]);

        $this->expectException(ValidationException::class);

        app(LeaveDurationService::class)->calculate(
            $type,
            '2026-10-20',
            '2029-10-20'
        );
    }

    public function test_employee_only_sees_own_performance_assessment(): void
    {
        $employee = Employee::factory()->create();

        $user = User::factory()
            ->withRole(UserRole::Pegawai)
            ->create([
                'employee_id' => $employee->id,
            ]);

        $otherEmployee = Employee::factory()->create();

        $admin = User::factory()
            ->withRole(UserRole::AdminKepegawaian)
            ->create();

        PerformanceAssessment::query()->create([
            'employee_id' => $employee->id,
            'assessment_year' => 2025,
            'score' => 90,
            'predicate' => 'Sangat Baik',
            'status' => 'verified',
            'recorded_by' => $admin->id,
        ]);

        PerformanceAssessment::query()->create([
            'employee_id' => $otherEmployee->id,
            'assessment_year' => 2025,
            'score' => 80,
            'predicate' => 'Baik',
            'status' => 'verified',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($user)
            ->get(route('performance-assessments.index'))
            ->assertOk()
            ->assertSee('90.00')
            ->assertDontSee('80.00');
    }
}