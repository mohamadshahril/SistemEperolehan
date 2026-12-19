<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Outputs of the AI modules, each linked to the model run that produced it so
 * results can be traced and model accuracy (MAE, RMSE, MAPE, precision,
 * recall) can be reported.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_runs', function (Blueprint $table) {
            $table->id();
            $table->enum('model_type', [
                'demand_forecast', 'price_anomaly', 'supplier_score', 'supplier_recommendation', 'ocr',
            ]);
            $table->string('model_name', 50)->comment('e.g. prophet, ets, isolation_forest, paddleocr');
            $table->string('model_version', 30)->nullable();
            $table->jsonb('parameters')->nullable();
            $table->jsonb('metrics')->nullable()->comment('e.g. {"mae":..,"rmse":..,"mape":..}');
            $table->enum('status', ['Running', 'Completed', 'Failed'])->default('Running');
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['model_type', 'status']);
        });

        // UC28 Forecast Demand
        Schema::create('demand_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_model_run_id')->nullable()->constrained('ai_model_runs')->nullOnDelete();
            $table->string('location_iso_code', 20);
            $table->foreignId('vot_id')->nullable()->constrained('vots')->nullOnDelete();
            $table->foreignId('item_category_id')->nullable()->constrained('item_categories')->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('predicted_amount', 15, 2);
            $table->decimal('lower_bound', 15, 2)->nullable();
            $table->decimal('upper_bound', 15, 2)->nullable();
            // Filled in after the period ends, to measure accuracy
            $table->decimal('actual_amount', 15, 2)->nullable();
            $table->timestamps();

            $table->foreign('location_iso_code')->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->index(['location_iso_code', 'period_start']);
        });

        // UC15 Detect Price Anomaly: subject is a tender_bid_item or an invoice_item
        Schema::create('price_anomalies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_model_run_id')->nullable()->constrained('ai_model_runs')->nullOnDelete();
            $table->morphs('subject');
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->decimal('observed_price', 12, 2);
            $table->decimal('expected_price', 12, 2)->nullable();
            $table->decimal('anomaly_score', 8, 5);
            $table->boolean('is_anomaly')->default(false);
            $table->enum('review_status', ['Unreviewed', 'Confirmed', 'Dismissed'])->default('Unreviewed');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
            $table->timestamps();

            $table->index(['is_anomaly', 'review_status']);
        });

        // UC10 Score Supplier Performance
        Schema::create('supplier_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_model_run_id')->nullable()->constrained('ai_model_runs')->nullOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('on_time_delivery_rate', 5, 2)->nullable()->comment('percent');
            $table->decimal('discrepancy_rate', 5, 2)->nullable()->comment('percent');
            $table->decimal('price_competitiveness', 5, 2)->nullable()->comment('0-100');
            $table->decimal('overall_score', 5, 2)->comment('0-100');
            $table->jsonb('details')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'period_end']);
        });

        // UC14 Recommend Suppliers
        Schema::create('supplier_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_model_run_id')->nullable()->constrained('ai_model_runs')->nullOnDelete();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('tender_bid_id')->nullable()->constrained('tender_bids')->cascadeOnDelete();
            $table->unsignedSmallInteger('rank');
            $table->decimal('score', 5, 2)->comment('0-100');
            $table->jsonb('reasons')->nullable();
            $table->timestamps();

            $table->unique(['tender_id', 'vendor_id', 'ai_model_run_id']);
        });

        // UC09 Evaluate Supplier Performance (officer's evaluation, may use the AI score)
        Schema::create('vendor_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('supplier_score_id')->nullable()->constrained('supplier_scores')->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('delivery_score', 5, 2)->nullable();
            $table->decimal('quality_score', 5, 2)->nullable();
            $table->decimal('price_score', 5, 2)->nullable();
            $table->decimal('service_score', 5, 2)->nullable();
            $table->decimal('overall_score', 5, 2);
            $table->boolean('flagged_for_review')->default(false);
            $table->text('remarks')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vendor_id', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_evaluations');
        Schema::dropIfExists('supplier_recommendations');
        Schema::dropIfExists('supplier_scores');
        Schema::dropIfExists('price_anomalies');
        Schema::dropIfExists('demand_forecasts');
        Schema::dropIfExists('ai_model_runs');
    }
};
