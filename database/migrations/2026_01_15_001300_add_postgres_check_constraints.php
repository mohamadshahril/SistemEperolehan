<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business rules enforced by PostgreSQL itself, so bad data is rejected even if
 * a controller misses a validation. Skipped on SQLite (used by the test suite).
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> name => [table, condition] */
    private array $checks = [
        'chk_budgets_allocated' => ['budgets', 'allocated_amount >= 0'],
        'chk_budgets_threshold' => ['budgets', 'alert_threshold_percent BETWEEN 0 AND 100'],
        'chk_type_proc_range' => ['type_procurements', 'max_amount IS NULL OR min_amount IS NULL OR max_amount > min_amount'],
        'chk_pr_budget' => ['purchase_requests', 'budget >= 0'],
        'chk_pr_items_qty' => ['purchase_items', 'quantity > 0'],
        'chk_pr_items_price' => ['purchase_items', 'unit_price IS NULL OR unit_price >= 0'],
        'chk_matrix_range' => ['approval_matrices', 'max_amount IS NULL OR max_amount > min_amount'],
        'chk_matrix_dates' => ['approval_matrices', 'effective_to IS NULL OR effective_to >= effective_from'],
        'chk_delegation_dates' => ['approval_delegations', 'ends_at >= starts_at'],
        'chk_delegation_self' => ['approval_delegations', 'delegate_id <> delegator_id'],
        'chk_tender_dates' => ['tenders', 'closing_date >= opening_date'],
        'chk_tender_items_qty' => ['tender_items', 'quantity > 0'],
        'chk_bids_amount' => ['tender_bids', 'bid_amount >= 0'],
        'chk_bid_items_price' => ['tender_bid_items', 'unit_price >= 0 AND quantity > 0'],
        'chk_po_amounts' => ['purchase_orders', 'subtotal >= 0 AND tax_amount >= 0 AND total_amount >= 0'],
        'chk_po_items' => ['purchase_order_items', 'quantity > 0 AND unit_price >= 0 AND received_quantity >= 0'],
        'chk_do_items_qty' => ['delivery_order_items', 'quantity_delivered >= 0 AND quantity_accepted >= 0 AND quantity_rejected >= 0 AND quantity_accepted + quantity_rejected <= quantity_delivered'],
        'chk_invoice_amount' => ['invoices', 'total_amount >= 0'],
        'chk_invoice_dates' => ['invoices', 'due_date IS NULL OR invoice_date IS NULL OR due_date >= invoice_date'],
        'chk_payment_amount' => ['payments', 'amount > 0'],
        'chk_forecast_period' => ['demand_forecasts', 'period_end >= period_start'],
        'chk_supplier_score' => ['supplier_scores', 'overall_score BETWEEN 0 AND 100'],
        'chk_recommend_score' => ['supplier_recommendations', 'score BETWEEN 0 AND 100'],
        'chk_vendor_eval_score' => ['vendor_evaluations', 'overall_score BETWEEN 0 AND 100'],
    ];

    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->checks as $name => [$table, $condition]) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$condition})");
        }

        // Only one active approval rule per document, level and starting amount at a time
        DB::statement('CREATE UNIQUE INDEX uq_matrix_active ON approval_matrices (document_type, approval_level, min_amount, COALESCE(type_procurement_id, 0)) WHERE is_active');
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS uq_matrix_active');
        foreach ($this->checks as $name => [$table]) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
        }
    }
};
