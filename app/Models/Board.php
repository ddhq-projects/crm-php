<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BoardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class Board extends Model
{
    /** @use HasFactory<BoardFactory> */
    use HasFactory;

    protected $table = 'boards';

    /**
     * Cases placed on this board, with the board-specific column and order.
     *
     * @return BelongsToMany<CrmCase, $this>
     */
    public function cases(): BelongsToMany
    {
        return $this->belongsToMany(CrmCase::class, 'board_case', 'board_id', 'case_id')
            ->withPivot(['status', 'position'])
            ->withTimestamps();
    }

    /**
     * Board cards (one row per case on this board).
     *
     * @return HasMany<BoardCase, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(BoardCase::class);
    }
}
