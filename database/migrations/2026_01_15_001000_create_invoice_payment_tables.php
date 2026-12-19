<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supplier invoices with OCR output (UC22, UC23), three-way matching (UC24)
 * and payments (UC25, UC26).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->string('invoice_number', 50);
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            // OCR (PaddleOCR via oar-ocr)
            $table->enum('ocr_status', ['Pending', 'Processing', 'Completed', 'Failed', 'Not Required'])->default('Pending');
            $table->jsonb('ocr_data')->nullable()->comment('Fields extracted by OCR');
            $table->decimal('ocr_confidence', 5, 2)->nullable();
            // Three-way match: PO vs GRN vs invoice
            $table->enum('match_status', ['Pending', 'Matched', 'Mismatch', 'Overridden'])->default('Pending');
            $table->jsonb('match_details')->nullable()->comment('Differences found per line');
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->boolean('anomaly_flag')->default(false);
            $table->enum('status', [
                'Submitted', 'Verified', 'On Hold', 'Approved', 'Partially Paid', 'Paid', 'Rejected', 'Cancelled',
            ])->default('Submitted');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Rejects a duplicate invoice from the same supplier
            $table->unique(['vendor_id', 'invoice_number']);
            $table->index(['status', 'due_date']);
            $table->index(['purchase_order_id', 'match_status']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 15, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->string('payment_ref_no', 50)->unique();
            $table->date('payment_date')->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', ['EFT', 'Online Banking', 'Cheque'])->default('EFT');
            $table->enum('status', ['Pending Approval', 'Approved', 'Paid', 'Failed', 'Cancelled'])->default('Pending Approval');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
