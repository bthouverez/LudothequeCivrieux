<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->date('started_at');
            $table->date('limit_at');
            $table->date('returned_at')->nullable();
            $table->integer('extensions')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('copy_loan', function (Blueprint $table) {
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('copy_id')->constrained('copies')->cascadeOnDelete();
            $table->primary(['loan_id', 'copy_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('copy_loan');
        Schema::dropIfExists('loans');
    }
};
