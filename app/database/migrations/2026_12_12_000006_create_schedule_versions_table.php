<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('rule_set_id')->nullable()->constrained()->nullOnDelete();
            $table->jsonb('shifts');
            $table->char('content_hash', 64);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();

            $table->unique(['schedule_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_versions');
    }
};
