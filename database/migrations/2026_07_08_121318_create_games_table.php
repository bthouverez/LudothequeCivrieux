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
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('description')->nullable();
            $table->string('barcode')->unique();
            $table->timestamp('acquired_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('image_url')->nullable();
//  etagere         varchar [note: 'Classement physique par âge']
//  emplacement     varchar
//  pretable        boolean [default: true, note: 'false = consultation sur place uniquement']
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
