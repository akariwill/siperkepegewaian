<?php
namespace Database\Factories;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
class WorkUnitFactory extends Factory { protected $model = WorkUnit::class; public function definition(): array { return ['code' => fake()->unique()->bothify('UNIT-###'), 'name' => fake()->company(), 'type' => 'bidang', 'is_active' => true]; } }
