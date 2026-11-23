<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CaseStatus;
use Database\Factories\BoardCaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A case's membership on one board: its column and its position on that board.
 *
 * Status is shared with the case, so a move on any board changes the case too;
 * positions are per board and never leave the row they belong to.
 */
#[Fillable(['board_id', 'case_id', 'status', 'position'])]
class BoardCase extends Model
{
    /** @use HasFactory<BoardCaseFactory> */
    use HasFactory;

    protected $table = 'board_case';

    /**
     * Flowforge position column: DECIMAL(20,10) read as a precise string.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => CaseStatus::class,
        'position' => 'decimal:10',
    ];

    /**
     * @return BelongsTo<Board, $this>
     */
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    /**
     * @return BelongsTo<CrmCase, $this>
     */
    public function case(): BelongsTo
    {
        return $this->belongsTo(CrmCase::class, 'case_id');
    }
}
