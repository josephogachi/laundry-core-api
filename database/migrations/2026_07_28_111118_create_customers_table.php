<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique(); // Crucial for M-Pesa and WhatsApp APIs
            $table->string('email')->nullable()->unique();
            $table->integer('loyalty_points')->default(0);
            
            // Tracks their primary branch, but nullable in case they register online first
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};