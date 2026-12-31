<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goal_bank_bankers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goal_bank_id')->constrained('goal_banks')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('contact', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['goal_bank_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_bank_bankers');
    }
};
