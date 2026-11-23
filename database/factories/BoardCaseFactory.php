<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CaseStatus;
use App\Models\Board;
use App\Models\BoardCase;
use App\Models\CrmCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardCase>
 */
class BoardCaseFactory extends Factory
{
    protected $model = BoardCase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'board_id' => Board::factory(),
            'case_id' => CrmCase::factory(),
            'status' => CaseStatus::New,
            'position' => '65535',
        ];
    }

    public function inBoard(Board $board): static
    {
        return $this->state(fn (array $attributes): array => [
            'board_id' => $board->getKey(),
        ]);
    }

    public function forCase(CrmCase $case): static
    {
        return $this->state(fn (array $attributes): array => [
            'case_id' => $case->getKey(),
            'status' => $case->status,
        ]);
    }

    public function status(CaseStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
        ]);
    }
}
