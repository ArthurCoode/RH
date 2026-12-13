<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->foreignId('rule_set_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->unique(['unit_id', 'week_start']);
            $table->index(['company_id', 'week_start']);
        });

        Schema::create('schedule_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20);
            $table->bigInteger('score_hard')->nullable();
            $table->bigInteger('score_medium')->nullable();
            $table->bigInteger('score_soft')->nullable();
            $table->jsonb('snapshot')->nullable();
            $table->unsignedInteger('progress_count')->default(0);
            $table->unsignedInteger('elapsed_ms')->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['schedule_id', 'started_at']);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('start_minute');
            $table->unsignedSmallInteger('end_minute');
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->string('source', 20)->default('solver');
            $table->boolean('pinned')->default(false);
            $table->timestamps();

            $table->index(['schedule_id', 'date']);
            $table->index(['employee_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('schedule_runs');
        Schema::dropIfExists('schedules');
    }
};
