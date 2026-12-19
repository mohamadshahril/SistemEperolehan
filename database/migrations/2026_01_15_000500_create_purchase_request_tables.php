<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Purchase requisitions (replacing AIM's physical purchase form) and their items.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            // User account that created the record
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            // Applicant's staff number (users.staff_id)
            $table->string('applicant_id', 30)->index();
            $table->string('purchase_ref_no')->nullable()->unique();
            $table->string('title');
            $table->foreignId('type_procurement_id')->constrained('type_procurements')->restrictOnDelete();
            $table->foreignId('file_reference_id')->constrained('file_references')->restrictOnDelete();
            $table->foreignId('vot_id')->constrained('vots')->restrictOnDelete();
            // Unit whose budget is charged
            $table->string('location_iso_code', 20)->index();
            $table->foreignId('budget_id')->nullable()->constrained('budgets')->restrictOnDelete();
            // Estimated total in RM (kept as "budget" for the existing pages)
            $table->decimal('budget', 15, 2);
            $table->date('required_date')->nullable();
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable();

            // Budget check (UC02)
            $table->enum('budget_check_status', ['Not Checked', 'Sufficient', 'Insufficient'])->default('Not Checked');
            $table->timestamp('budget_checked_at')->nullable();

            // Workflow
            $table->foreignId('status_id')->constrained('statuses')->restrictOnDelete();
            $table->enum('current_approval_level', ['BRANCH', 'TERRITORY', 'HQ'])->nullable();
            $table->dateTime('submitted_at')->nullable();
            // Final decision summary; the full history is in the approvals table
            $table->text('approval_remarks')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('applicant_id')->references('staff_id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('location_iso_code')->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['status_id', 'submitted_at']);
            $table->index(['approved_by', 'approved_at']);
            $table->index(['location_iso_code', 'status_id']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            // Copy of the parent reference number, kept for existing reports
            $table->string('purchase_ref_no')->nullable()->index();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('item_name');
            $table->string('item_code', 30)->nullable();
            $table->text('purpose')->nullable();
            $table->string('unit', 20)->nullable()->index()->comment('item_units.unit_code');
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->decimal('total_price', 15, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('unit')->references('unit_code')->on('item_units')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchase_requests');
    }
};
