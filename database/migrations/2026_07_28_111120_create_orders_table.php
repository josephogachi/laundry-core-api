<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // e.g., ORD-0001
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            
            // Track the laundry pipeline
            $table->string('status')->default('received'); // received, washing, ironing, ready, out_for_delivery, delivered
            $table->string('payment_status')->default('unpaid'); // unpaid, partial, paid
            
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->text('special_instructions')->nullable();
            $table->string('tracking_barcode')->nullable(); // For the POS barcode/QR tracking
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
