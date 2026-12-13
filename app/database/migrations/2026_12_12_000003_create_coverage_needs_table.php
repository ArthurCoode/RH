<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coverage_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->unsignedSmallInteger('start_minute');
            $table->unsignedSmallInteger('end_minute');
            $table->foreignId('skill_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('min_people');
            $table->timestamps();

            $table->index(['unit_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coverage_needs');
    }
};
