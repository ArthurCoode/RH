<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Leads do diagnóstico público. Não pertence a empresa (sem company_id):
        // a pessoa ainda não tem conta. Base legal: consentimento (LGPD, art. 7º, I).
        Schema::create('diagnostic_leads', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254);
            $table->timestamp('consented_at');
            $table->string('consent_version', 32);
            $table->text('consent_text');
            // Entradas e resultado do diagnóstico, sem nomes de funcionários.
            $table->jsonb('diagnostic');
            $table->timestamps();

            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostic_leads');
    }
};
