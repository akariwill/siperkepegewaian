<?php
namespace Database\Factories;
use App\Enums\DayBasis;
use App\Enums\EmploymentStatus;
use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;
class LeaveTypeFactory extends Factory { protected $model = LeaveType::class; public function definition(): array { return ['code' => fake()->unique()->bothify('CUTI-###'), 'name' => 'Cuti '.fake()->word(), 'employment_status' => EmploymentStatus::Pns, 'max_days' => 12, 'day_basis' => DayBasis::Working, 'is_active' => true]; } }
