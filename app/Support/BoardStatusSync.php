<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\BoardCase;
use App\Models\CrmCase;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the case status and the status of every board card in step.
 *
 * A case has one status, and every board shows that same status. Moving a card
 * therefore changes the case (which fires `case.status_changed` once, through the
 * case observer) and the cards on the other boards; editing the case does the
 * mirror image. The guard stops the two paths from recursing into each other.
 */
final class BoardStatusSync
{
    private static int $depth = 0;

    public static function fromCard(BoardCase $card): void
    {
        if (self::$depth > 0) {
            return;
        }

        self::$depth++;

        try {
            DB::transaction(function () use ($card): void {
                $status = self::statusValue($card);

                BoardCase::query()
                    ->where('case_id', $card->case_id)
                    ->whereKeyNot($card->getKey())
                    ->where('status', '!=', $status)
                    ->update(['status' => $status, 'updated_at' => now()]);

                $case = CrmCase::query()->find($card->case_id);

                if ($case === null || $case->status->value === $status) {
                    return;
                }

                // Saving the case is what emits the single `case.status_changed`
                // event; the case observer calls back in here, which the guard stops.
                $case->status = $status;
                $case->save();
            });
        } finally {
            self::$depth--;
        }
    }

    public static function fromCase(CrmCase $case): void
    {
        if (self::$depth > 0) {
            return;
        }

        self::$depth++;

        try {
            BoardCase::query()
                ->where('case_id', $case->getKey())
                ->where('status', '!=', $case->status->value)
                ->update(['status' => $case->status->value, 'updated_at' => now()]);
        } finally {
            self::$depth--;
        }
    }

    private static function statusValue(BoardCase $card): string
    {
        $status = $card->status;

        return $status instanceof \BackedEnum ? (string) $status->value : (string) $status;
    }
}
