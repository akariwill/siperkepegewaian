<?php
namespace Database\Factories;
use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\Position;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
class EmployeeFactory extends Factory { protected $model = Employee::class; public function definition(): array { return ['nip' => fake()->unique()->numerify('##################'), 'name' => fake()->name(), 'employment_status' => EmploymentStatus::Pns, 'rank' => 'Penata Muda / III.a', 'position_id' => Position::factory(), 'work_unit_id' => WorkUnit::factory(), 'is_active' => true]; } }
