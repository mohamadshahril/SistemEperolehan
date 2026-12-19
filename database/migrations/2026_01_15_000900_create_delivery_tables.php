<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Goods receiving (UC20) and discrepancies / returns (UC21).
 * A delivery order is the supplier's DO; once received it carries the GRN number.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->string('do_number')->unique()->comment('Supplier delivery order number');
            $table->string('grn_number')->nullable()->unique()->comment('Goods Received Note number');
            $table->date('delivery_date');
            $table->string('file_path')->nullable();
            $table->enum('status', ['Pending', 'Received', 'Partially Received', 'Rejected'])->default('Pending');
            // Kept for the existing "Confirm Delivery" pages
            $table->boolean('is_received')->default(false);
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('delivery_date');
            $table->index(['purchase_order_id', 'status']);
        });

        Schema::create('delivery_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained('delivery_orders')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->restrictOnDelete();
            $table->decimal('quantity_delivered', 12, 2);
            $table->decimal('quantity_accepted', 12, 2)->default(0);
            $table->decimal('quantity_rejected', 12, 2)->default(0);
            $table->enum('condition', ['Good', 'Damaged', 'Wrong Item', 'Short'])->default('Good');
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['delivery_order_id', 'purchase_order_item_id']);
        });

        Schema::create('delivery_discrepancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained('delivery_orders')->cascadeOnDelete();
            $table->foreignId('delivery_order_item_id')->nullable()->constrained('delivery_order_items')->cascadeOnDelete();
            $table->enum('discrepancy_type', ['Short Delivery', 'Damaged', 'Wrong Item', 'Excess', 'Late Delivery']);
            $table->decimal('quantity', 12, 2)->nullable();
            $table->text('description')->nullable();
            $table->string('evidence_path')->nullable();
            $table->enum('resolution', ['Replacement', 'Return', 'Credit Note', 'Accepted'])->nullable();
            $table->enum('status', ['Open', 'Supplier Notified', 'Resolved', 'Closed'])->default('Open');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['delivery_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_discrepancies');
        Schema::dropIfExists('delivery_order_items');
        Schema::dropIfExists('delivery_orders');
    }
};
