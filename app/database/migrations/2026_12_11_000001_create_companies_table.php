<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('legal_name', 160);
            $table->string('trade_name', 160)->nullable();
            // Só dígitos (14). Opcional no cadastro inicial; obrigatório antes de gerar documentos.
            $table->string('cnpj', 14)->nullable()->unique();
            $table->string('plan', 32)->default('free');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
