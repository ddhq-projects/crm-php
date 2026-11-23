<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the CRM tables, leaving any table that already exists untouched.
     *
     * The legacy database ships these tables with the same names and columns;
     * running this migration on a copy of it must not recreate or empty them.
     */
    public function up(): void
    {
        if (! Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('company')->default('');
                $table->string('email')->default('');
                $table->string('phone')->default('');
                $table->text('notes')->default('');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('contacts')) {
            Schema::create('contacts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('name');
                $table->string('job_title')->default('');
                $table->string('email')->default('');
                $table->string('phone')->default('');
                $table->text('notes')->default('');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cases')) {
            Schema::create('cases', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->string('kind')->default('lead');
                $table->string('status')->default('new');
                $table->string('priority')->default('normal');
                $table->date('due_date')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->text('description')->default('');
                $table->timestamps();

                $table->index('client_id');
                $table->index('assignee_id');
                $table->index('status');
                $table->index('kind');
            });
        }

        if (! Schema::hasTable('case_contacts')) {
            Schema::create('case_contacts', function (Blueprint $table): void {
                $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
                $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();

                $table->primary(['case_id', 'contact_id']);
                $table->index('contact_id');
            });
        }

        if (! Schema::hasTable('plugins')) {
            Schema::create('plugins', function (Blueprint $table): void {
                $table->string('slug')->primary();
                $table->boolean('enabled')->default(false);
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('case_contacts');
        Schema::dropIfExists('cases');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('plugins');
    }
};
