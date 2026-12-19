<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-level approval (Branch -> Territory -> HQ):
 * - approval_matrices: who approves which document at which amount (UC35)
 * - approval_delegations: temporary transfer of approval authority (UC06)
 * - approvals: one row per approval step taken on a document (UC04, UC05, UC18)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_matrices', function (Blueprint $table) {
            $table->id();
            $table->enum('document_type', ['purchase_request', 'purchase_order']);
            $table->enum('approval_level', ['BRANCH', 'TERRITORY', 'HQ']);
            $table->unsignedSmallInteger('sequence')->default(1);
            // Applies when min_amount < amount <= max_amount; null max_amount = no upper limit
            $table->decimal('min_amount', 15, 2)->default(0);
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->foreignId('approver_role_id')->constrained('roles')->restrictOnDelete();
            // Optional: rule only for one procurement type
            $table->foreignId('type_procurement_id')->nullable()->constrained('type_procurements')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['document_type', 'is_active', 'min_amount']);
        });

        Schema::create('approval_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delegator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('delegate_id')->constrained('users')->restrictOnDelete();
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['delegator_id', 'is_active', 'starts_at', 'ends_at']);
            $table->index('delegate_id');
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            // purchase_requests or purchase_orders
            $table->morphs('approvable');
            $table->enum('approval_level', ['BRANCH', 'TERRITORY', 'HQ']);
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->foreignId('approval_matrix_id')->nullable()->constrained('approval_matrices')->nullOnDelete();
            // Approver the step was assigned to
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            // User who actually acted (the delegate when a delegation applies)
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('delegation_id')->nullable()->constrained('approval_delegations')->nullOnDelete();
            $table->enum('decision', ['Pending', 'Approved', 'Rejected', 'Returned', 'Skipped'])->default('Pending');
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['approvable_type', 'approvable_id', 'sequence']);
            $table->index(['approver_id', 'decision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('approval_delegations');
        Schema::dropIfExists('approval_matrices');
    }
};
