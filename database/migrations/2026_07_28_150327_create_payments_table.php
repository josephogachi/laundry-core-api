<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('phone');
            $table->string('merchant_request_id')->nullable();
            $table->string('checkout_request_id')->unique()->nullable();
            $table->string('mpesa_receipt_number')->unique()->nullable();
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->text('result_desc')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};