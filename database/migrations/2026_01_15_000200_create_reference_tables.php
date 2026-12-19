<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lookup tables: VOT (budget codes), file references, procurement types,
 * statuses, item units, item categories and the item catalogue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vots', function (Blueprint $table) {
            $table->id();
            $table->string('vot_code', 20)->unique();
            $table->string('vot_description', 100);
            $table->tinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('file_references', function (Blueprint $table) {
            $table->id();
            $table->string('file_code', 50)->unique();
            $table->string('file_description', 100);
            // Root reference points to itself
            $table->string('parent_file_code', 50)->nullable()->index();
            $table->tinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('file_references', function (Blueprint $table) {
            $table->foreign('parent_file_code')->references('file_code')->on('file_references')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('type_procurements', function (Blueprint $table) {
            $table->id();
            $table->string('procurement_code', 20)->unique();
            $table->string('procurement_description', 100);
            // Amount range in which this method applies (e.g. direct purchase vs quotation vs tender)
            $table->decimal('min_amount', 15, 2)->nullable();
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->unsignedSmallInteger('min_quotations')->nullable()->comment('Minimum number of quotations required');
            $table->tinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_final')->default(false)->comment('No further action once reached');
            $table->timestamps();
        });

        // Requisition statuses are required by the application, so they are created with the table
        $now = now();
        DB::table('statuses')->insert([
            ['name' => 'Draft', 'description' => 'Saved but not submitted', 'sort_order' => 1, 'is_final' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pending', 'description' => 'Waiting for approval', 'sort_order' => 2, 'is_final' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Returned', 'description' => 'Returned to the requester for revision', 'sort_order' => 3, 'is_final' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Approved', 'description' => 'Request has been approved', 'sort_order' => 4, 'is_final' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Rejected', 'description' => 'Request has been rejected', 'sort_order' => 5, 'is_final' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cancelled', 'description' => 'Cancelled by the requester', 'sort_order' => 6, 'is_final' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('item_units', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code', 20)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        // Categories group items for reporting and demand forecasting
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_code', 20)->unique();
            $table->string('name', 100);
            $table->foreignId('parent_id')->nullable()->constrained('item_categories')->nullOnDelete();
            $table->foreignId('default_vot_id')->nullable()->constrained('vots')->nullOnDelete();
            $table->tinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        // Item catalogue: gives the AI modules a consistent item to track prices and demand against
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('item_category_id')->nullable()->constrained('item_categories')->nullOnDelete();
            $table->string('unit_code', 20)->nullable()->index();
            $table->decimal('last_unit_price', 12, 2)->nullable();
            $table->tinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('unit_code')->references('unit_code')->on('item_units')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
        Schema::dropIfExists('item_categories');
        Schema::dropIfExists('item_units');
        Schema::dropIfExists('statuses');
        Schema::dropIfExists('type_procurements');
        Schema::dropIfExists('file_references');
        Schema::dropIfExists('vots');
    }
};
