<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->time('time_in')->nullable()->change();
            $table->time('time_out')->nullable()->change(); // Just in case
            $table->decimal('lat', 10, 8)->nullable()->change();
            $table->decimal('long', 11, 8)->nullable()->change();
            $table->string('photo_path')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            // Revert to non-nullable (careful if data exists!)
            // We usually don't revert nullable -> not nullable if we expect nulls.
            // But for correctness:
            //$table->time('time_in')->nullable(false)->change();
        });
    }
};
