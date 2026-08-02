<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('customers', function (Blueprint $table) {
        // Add these only if they don't already exist
        if (!Schema::hasColumn('customers', 'password')) {
            $table->string('password')->nullable();
        }
        if (!Schema::hasColumn('customers', 'referral_code')) {
            $table->string('referral_code')->nullable()->unique();
        }
        if (!Schema::hasColumn('customers', 'loyalty_balance')) {
            $table->decimal('loyalty_balance', 8, 2)->default(0);
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            //
        });
    }
};
