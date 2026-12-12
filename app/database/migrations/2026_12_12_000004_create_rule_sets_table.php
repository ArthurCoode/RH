<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Regras de jornada versionadas. company_id NULL = padrão do sistema.
 * Uma versão nunca é editada: mudou a regra, nasce uma versão nova com nova vigência.
 * Assim uma escala antiga sempre aponta para as regras com que foi validada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->date('valid_from');
            $table->jsonb('rules');
            $table->string('source', 255);
            $table->date('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'version']);
            $table->index(['company_id', 'valid_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_sets');
    }
};
