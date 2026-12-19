<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Purchase orders (UC17-UC19), linked back to the requisition and the awarded quotation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('purchase_request_id')->nullable()->constrained('purchase_requests')->restrictOnDelete();
            $table->foreignId('tender_id')->nullable()->constrained('tenders')->restrictOnDelete();
            $table->foreignId('tender_bid_id')->nullable()->constrained('tender_bids')->restrictOnDelete();
            $table->string('location_iso_code', 20)->nullable()->index();
            $table->foreignId('budget_id')->nullable()->constrained('budgets')->restrictOnDelete();
            $table->text('details')->nullable();
            $table->string('attachment_path')->nullable();
            $table->date('order_date')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->text('delivery_address')->nullable();
            $table->string('payment_terms')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('status', [
                'Draft', 'Pending Approval', 'Approved', 'Issued', 'Acknowledged', 'Declined',
                'Partially Delivered', 'Delivered', 'Closed', 'Cancelled',
            ])->default('Draft');
            // High-value POs go through the approvals table (UC18)
            $table->boolean('requires_approval')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            // Supplier acknowledgement (UC19)
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('confirmed_delivery_date')->nullable();
            $table->text('supplier_remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('location_iso_code')->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['status', 'order_date']);
            $table->index('vendor_id');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained('purchase_items')->nullOnDelete();
            $table->foreignId('tender_bid_item_id')->nullable()->constrained('tender_bid_items')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('description');
            $table->string('unit_code', 20)->nullable();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 15, 2);
            // Running total from delivery_order_items, used for partial deliveries
            $table->decimal('received_quantity', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('unit_code')->references('unit_code')->on('item_units')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
