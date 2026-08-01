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
    Schema::table('users', function (Blueprint $table) {
        $table->string('referral_code')->unique()->nullable()->after('password');
        $table->decimal('loyalty_balance', 10, 2)->default(0)->after('referral_code');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['referral_code', 'loyalty_balance']);
    });
}
};
