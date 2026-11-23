<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Enums\CaseType;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmCase>
 */
class CrmCaseFactory extends Factory
{
    protected $model = CrmCase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => null,
            'assignee_id' => null,
            'title' => fake()->sentence(4),
            'kind' => CaseType::Lead,
            'status' => CaseStatus::New,
            'priority' => CasePriority::Normal,
            'due_date' => fake()->optional()->dateTimeBetween('now', '+2 months')?->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 0, 5000),
            'description' => fake()->paragraph(),
        ];
    }

    public function forCustomer(?Customer $customer = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_id' => $customer?->id ?? Customer::factory(),
        ]);
    }

    public function assignedTo(?User $user = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'assignee_id' => $user?->id ?? User::factory(),
        ]);
    }

    public function status(CaseStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
        ]);
    }
}
