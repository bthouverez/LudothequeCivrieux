<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    /*
     * Table famille {
  id            int       [pk, increment]
  nom           varchar   [not null]
  adresse       varchar
  ville         varchar
  code_postal   varchar
  email         varchar
  telephone     varchar
  nb_enfants    int
  date_adhesion date
  depot_caution date [note: 'Validité un an']
  notes         text

  Note: 'Un adhérent = une famille'
}

     */
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('postcode')->nullable();
            $table->string('city')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->integer('nb_children')->nullable();
            $table->timestamp('member_since')->nullable();
            $table->timestamp('security_deposit')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('families');
    }
};
