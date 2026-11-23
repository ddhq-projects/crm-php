<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\CaseStatus;
use App\Models\CrmCase;
use App\Support\BoardStatusSync;
use App\Support\HookManager;

final class CrmCaseObserver
{
    public function __construct(private readonly HookManager $hooks) {}

    public function created(CrmCase $case): void
    {
        $this->hooks->dispatch('case.created', $case);
    }

    /**
     * One update event per save, plus a status event only when the status
     * actually changed. The board cards follow the case status.
     */
    public function updated(CrmCase $case): void
    {
        $this->hooks->dispatch('case.updated', $case, $case->getOriginal());

        if (! $case->wasChanged('status')) {
            return;
        }

        BoardStatusSync::fromCase($case);

        $from = $case->getOriginal('status');
        $to = $case->status;

        $this->hooks->dispatch(
            'case.status_changed',
            $case,
            $from instanceof CaseStatus ? $from->value : (string) $from,
            $to instanceof CaseStatus ? $to->value : (string) $to,
        );
    }

    /**
     * Comments are polymorphic, so no foreign key can clean them up; they are
     * removed here instead of being left pointing at a missing record.
     */
    public function deleted(CrmCase $case): void
    {
        $case->comments()->withTrashed()->forceDelete();

        $this->hooks->dispatch('case.deleted', $case);
    }
}
