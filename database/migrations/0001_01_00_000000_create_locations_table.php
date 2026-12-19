<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AIM organisational structure.
 *
 * Every HQ department, Territory (Wilayah) and Branch (Cawangan) is one row,
 * linked to its parent through parent_iso_code. Users, budgets, requisitions
 * and approval routing are all tied to a location.
 *
 * Created before the users table because users.location_iso_code references it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('location_iso_code', 20)->unique();
            $table->string('location_name', 100)->unique();
            // HQ = Ibu Pejabat, DEPARTMENT = HQ department, TERRITORY = Wilayah, BRANCH = Cawangan
            $table->enum('location_type', ['HQ', 'DEPARTMENT', 'TERRITORY', 'BRANCH'])->default('BRANCH');
            // Root (HQ) points to itself, as the existing UI expects a parent code
            $table->string('parent_iso_code', 20)->nullable()->index();
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->tinyInteger('status')->default(1)->comment('1 = active, 2 = inactive');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['location_type', 'status']);
        });

        // Self-reference added after the unique index on location_iso_code exists
        Schema::table('locations', function (Blueprint $table) {
            $table->foreign('parent_iso_code')
                ->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
