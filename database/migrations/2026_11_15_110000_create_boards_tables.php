<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('boards')) {
            Schema::create('boards', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('board_case')) {
            Schema::create('board_case', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
                $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
                $table->string('status')->default('new');
                $table->decimal('position', 20, 10)->default(0);
                $table->timestamps();

                $table->unique(['board_id', 'case_id']);
                $table->index(['board_id', 'status', 'position']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('board_case');
        Schema::dropIfExists('boards');
    }
};
