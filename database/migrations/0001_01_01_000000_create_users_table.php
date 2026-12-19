<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Staff number; purchase_requests.applicant_id refers to it, so it must be unique
            $table->string('staff_id', 30)->nullable()->unique();
            $table->string('name');
            // Malaysian IC number (personal data). Stored as text so it can be encrypted at model level.
            $table->string('ic_no')->nullable();
            $table->string('location_iso_code', 20)->nullable()->index();
            $table->string('designation', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            // Laravel Fortify two-factor authentication
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('location_iso_code')
                ->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // Additional locations a staff member may act for (e.g. a Territory officer covering several Branches)
        Schema::create('user_locations', function (Blueprint $table) {
            $table->id();
            $table->string('staff_id', 30)->index();
            $table->string('location_iso_code', 20)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('staff_id')->references('staff_id')->on('users')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('location_iso_code')->references('location_iso_code')->on('locations')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->unique(['staff_id', 'location_iso_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_locations');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
