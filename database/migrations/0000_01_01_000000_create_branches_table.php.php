<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique(); // e.g., NAI-01
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('tax_number')->nullable(); // For POS receipts
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes(); // Never permanently delete a branch, for accounting safety
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};