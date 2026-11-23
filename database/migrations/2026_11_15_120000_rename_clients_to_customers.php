<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rename the legacy `clients` domain to `customers`.
 *
 * The historical `create_crm_tables` migration keeps creating the legacy
 * names on a fresh database, so this migration is the single path for both an
 * empty schema and a populated legacy copy. It only renames, so rows, indexes
 * and foreign keys survive; `down()` restores the previous names.
 *
 * Indexes are intentionally left alone: SQLite rewrites the index definitions
 * when a column is renamed, and the legacy database uses its own index names
 * (`idx_cases_client_id`), which a name-based drop would miss.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('clients', 'customers');

        Schema::table('contacts', function (Blueprint $table): void {
            $table->renameColumn('client_id', 'customer_id');
        });

        Schema::table('cases', function (Blueprint $table): void {
            $table->renameColumn('client_id', 'customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('cases', function (Blueprint $table): void {
            $table->renameColumn('customer_id', 'client_id');
        });

        Schema::table('contacts', function (Blueprint $table): void {
            $table->renameColumn('customer_id', 'client_id');
        });

        Schema::rename('customers', 'clients');
    }
};
