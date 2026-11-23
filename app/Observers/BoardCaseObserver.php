<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\BoardCase;
use App\Support\BoardStatusSync;

/**
 * Moving a card moves the case: the card's column is the case status.
 */
final class BoardCaseObserver
{
    public function updated(BoardCase $card): void
    {
        if (! $card->wasChanged('status')) {
            return;
        }

        BoardStatusSync::fromCard($card);
    }
}
