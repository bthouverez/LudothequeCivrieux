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
        // The volunteer who registered the loan. Nullable: loans created before
        // this column existed (and the ones imported from Access) have no author,
        // and removing a user must not delete the loans they handled.
        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('family_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
