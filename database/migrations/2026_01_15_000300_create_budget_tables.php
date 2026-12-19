<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Budget per organisational unit, VOT and financial year, with a ledger of
 * every movement. Available balance = allocated + adjustments - commitments
 * + released commitments - expenditure, all summed from budget_transactions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('location_iso_code', 20);
            $table->foreignId('vot_id')->constrained('vots')->restrictOnDelete();
            $table->unsignedSmallInteger('financial_year');
            $table->decimal('allocated_amount', 15, 2)->default(0);
            $table->decimal('alert_threshold_percent', 5, 2)->default(80)
                ->comment('Alert Finance when utilisation reaches this percentage');
            $table->enum('status', ['Draft', 'Active', 'Frozen', 'Closed'])->default('Draft');
            $table->text('notes')->nullable();
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('location_iso_code')->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['location_iso_code', 'vot_id', 'financial_year']);
            $table->index(['financial_year', 'status']);
        });

        Schema::create('budget_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->restrictOnDelete();
            $table->enum('transaction_type', [
                'Allocation', 'Adjustment', 'Commitment', 'Commitment Release', 'Expenditure',
            ]);
            // Positive or negative; the sign follows the effect on the available balance
            $table->decimal('amount', 15, 2);
            // Source document: purchase request, purchase order or payment
            $table->nullableMorphs('reference');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['budget_id', 'transaction_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_transactions');
        Schema::dropIfExists('budgets');
    }
};
