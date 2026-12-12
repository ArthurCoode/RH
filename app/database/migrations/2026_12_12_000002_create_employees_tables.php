<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pessoas da empresa (Fase 2). Sem CPF: só será necessário nos documentos (Fase 7).
 * Tempo em minutos e dinheiro em centavos, sempre inteiros (ADR 0004).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->timestamps();
        });

        // "Caixa" e "caixa" são a mesma competência.
        DB::statement('CREATE UNIQUE INDEX skills_company_id_lower_name_unique ON skills (company_id, lower(name))');

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('role_title', 80)->nullable();
            $table->unsignedSmallInteger('contract_weekly_minutes');
            $table->unsignedBigInteger('monthly_salary_cents')->nullable();
            $table->date('hired_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'active']);
            $table->index('unit_id');
        });

        Schema::create('employee_skill', function (Blueprint $table) {
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();

            $table->primary(['employee_id', 'skill_id']);
            $table->index('skill_id');
        });

        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // ISO-8601: 1 = segunda ... 7 = domingo
            $table->unsignedSmallInteger('start_minute');
            $table->unsignedSmallInteger('end_minute');
            $table->string('kind', 20); // unavailable | preferred
            $table->timestamps();

            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availabilities');
        Schema::dropIfExists('employee_skill');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('skills');
    }
};
