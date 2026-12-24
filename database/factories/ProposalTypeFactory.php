<?php
namespace Database\Factories;
use App\Models\ProposalType;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProposalTypeFactory extends Factory { protected $model = ProposalType::class; public function definition(): array { return ['code' => fake()->unique()->bothify('TYPE-###'), 'name' => fake()->words(3, true), 'requires_approval' => true, 'requires_letter' => false, 'requires_forwarding' => false, 'requires_external_result' => false, 'is_leave' => false, 'is_active' => true]; } }
