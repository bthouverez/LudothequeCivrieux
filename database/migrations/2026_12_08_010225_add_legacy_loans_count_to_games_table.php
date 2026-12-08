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
        // Number of loans the game had in the old Access software ("plus empruntés"
        // export). It is a figure computed from loans, so it doesn't belong in
        // the final schema: it's only there to help recognise games while the
        // boxes are being labelled. Drop this column before going live.
        Schema::table('games', function (Blueprint $table) {
            $table->unsignedInteger('legacy_loans_count')->default(0)->after('category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('legacy_loans_count');
        });
    }
};
