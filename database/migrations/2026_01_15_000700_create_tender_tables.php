<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sourcing: one "tender" table covers both a Request for Quotation (RFQ) and
 * a full tender, told apart by procurement_method. A bid is the supplier's
 * quotation. (Report terms: RFQ = tenders, Quotation = tender_bids.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenders', function (Blueprint $table) {
            $table->id();
            $table->string('tender_number')->unique();
            $table->enum('procurement_method', ['Quotation', 'Tender'])->default('Tender');
            // Approved requisition the RFQ was raised from
            $table->foreignId('purchase_request_id')->nullable()->constrained('purchase_requests')->restrictOnDelete();
            $table->foreignId('type_procurement_id')->nullable()->constrained('type_procurements')->nullOnDelete();
            $table->string('location_iso_code', 20)->nullable()->index();
            $table->string('title');
            $table->text('description');
            $table->decimal('estimated_budget', 15, 2)->nullable();
            $table->date('opening_date');
            $table->date('closing_date');
            $table->enum('status', ['Draft', 'Published', 'Closed', 'Awarded', 'Cancelled'])->default('Draft');
            $table->text('requirements')->nullable();
            $table->text('terms_conditions')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Award (UC16); foreign key added after tender_bids exists
            $table->unsignedBigInteger('awarded_bid_id')->nullable();
            $table->text('award_justification')->nullable();
            $table->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('awarded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('location_iso_code')->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->index(['status', 'closing_date']);
        });

        // Items the suppliers are asked to quote for, usually copied from the requisition
        Schema::create('tender_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained('purchase_items')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('description');
            $table->text('specification')->nullable();
            $table->string('unit_code', 20)->nullable();
            $table->decimal('quantity', 12, 2);
            $table->timestamps();

            $table->foreign('unit_code')->references('unit_code')->on('item_units')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        // Suppliers invited to quote (UC11)
        Schema::create('tender_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();

            $table->unique(['tender_id', 'vendor_id']);
        });

        // Supplier quotations (UC12) and their evaluation (UC13)
        Schema::create('tender_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->decimal('bid_amount', 15, 2);
            $table->text('proposal')->nullable();
            $table->text('technical_specifications')->nullable();
            $table->integer('delivery_timeline_days')->nullable();
            $table->date('validity_until')->nullable()->comment('Quotation validity date');
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['Submitted', 'Under Review', 'Accepted', 'Rejected', 'Withdrawn'])->default('Submitted');
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            // Evaluation
            $table->decimal('technical_score', 5, 2)->nullable();
            $table->decimal('financial_score', 5, 2)->nullable();
            $table->decimal('total_score', 5, 2)->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->text('evaluation_remarks')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // One bid per vendor per tender
            $table->unique(['tender_id', 'vendor_id']);
            $table->index('vendor_id');
        });

        Schema::create('tender_bid_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_bid_id')->constrained('tender_bids')->cascadeOnDelete();
            $table->foreignId('tender_item_id')->constrained('tender_items')->cascadeOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 15, 2);
            $table->integer('delivery_days')->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['tender_bid_id', 'tender_item_id']);
        });

        Schema::table('tenders', function (Blueprint $table) {
            $table->foreign('awarded_bid_id')->references('id')->on('tender_bids')->nullOnDelete();
        });

        Schema::create('tender_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type', 50);
            $table->unsignedBigInteger('file_size')->comment('bytes');
            $table->string('description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tender_id');
            $table->index('uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tender_documents');
        Schema::table('tenders', function (Blueprint $table) {
            $table->dropForeign(['awarded_bid_id']);
        });
        Schema::dropIfExists('tender_bid_items');
        Schema::dropIfExists('tender_bids');
        Schema::dropIfExists('tender_invitations');
        Schema::dropIfExists('tender_items');
        Schema::dropIfExists('tenders');
    }
};
