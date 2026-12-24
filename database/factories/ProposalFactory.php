<?php
namespace Database\Factories;
use App\Enums\ProposalStatus;
use App\Models\Employee;
use App\Models\Proposal;
use App\Models\ProposalType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProposalFactory extends Factory { protected $model = Proposal::class; public function definition(): array { return ['reference_number' => 'PUPR/'.now()->format('Ymd').'/'.strtoupper(fake()->unique()->bothify('???###')), 'employee_id' => Employee::factory(), 'proposal_type_id' => ProposalType::factory(), 'status' => ProposalStatus::Draft, 'subject' => fake()->sentence(4), 'description' => fake()->paragraph(), 'created_by' => User::factory(), 'updated_by' => null]; } }
