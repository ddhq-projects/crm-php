<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Move legacy deals into cases in a single transaction.
     *
     * The deals table is dropped only after every row was inserted, so a
     * failure leaves the original data untouched. Rows are inserted verbatim
     * (client, title, amounts, notes, timestamps) and mapped to the universal
     * case model: every deal becomes a normal-priority lead.
     */
    public function up(): void
    {
        if (! Schema::hasTable('deals')) {
            return;
        }

        DB::transaction(function (): void {
            $now = now()->toDateTimeString();

            /** @var array<int, object> $deals */
            $deals = DB::table('deals')->orderBy('id')->get();

            foreach ($deals as $deal) {
                DB::table('cases')->insert([
                    'client_id' => $deal->client_id ?? null,
                    'assignee_id' => null,
                    'title' => $deal->title,
                    'kind' => 'lead',
                    'status' => match ($deal->stage ?? null) {
                        'won' => 'resolved',
                        'lost' => 'closed',
                        'new' => 'new',
                        default => 'in_progress',
                    },
                    'priority' => 'normal',
                    'due_date' => $deal->expected_close_date ?? null,
                    'amount' => $deal->amount ?? 0,
                    'description' => $deal->notes ?? '',
                    'created_at' => $deal->created_at ?? $now,
                    'updated_at' => $deal->updated_at ?? $now,
                ]);
            }

            Schema::drop('deals');
        });
    }

    public function down(): void
    {
        // Legacy deals are not recreated. Rolling back means restoring the
        // pre-migration database copy described in the RFC.
    }
};
