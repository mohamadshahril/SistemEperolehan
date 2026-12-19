<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suppliers (vendors) and their registration documents.
 * A supplier who uses the supplier portal has a linked user account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // SSM company registration number
            $table->string('registration_no', 50)->nullable()->unique();
            $table->string('tax_registration_no', 50)->nullable()->comment('SST registration number');
            $table->string('vendor_category', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('website')->nullable();
            // Deprecated single-line address, kept because existing pages still search it
            $table->string('address')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postcode', 20)->nullable();
            $table->string('country', 2)->nullable()->default('MY')->comment('ISO 3166-1 alpha-2');
            // Bank details are sensitive: the model stores them encrypted, so text is used
            $table->string('bank_name')->nullable();
            $table->text('bank_account_no')->nullable();
            $table->string('bank_account_name')->nullable();
            // Supplier portal account
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            // Vendors created by staff are verified; self-registered suppliers start as Pending
            $table->enum('status', ['Pending', 'Verified', 'Rejected', 'Suspended', 'Blacklisted'])->default('Verified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['name', 'email']);
            $table->index('status');
        });

        Schema::create('vendor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('document_type', 50)->comment('e.g. SSM, bank statement, licence');
            $table->string('file_name');
            $table->string('file_path');
            $table->date('expiry_date')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vendor_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_documents');
        Schema::dropIfExists('vendors');
    }
};
