<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dashboard_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('San Medical Centre');
            $table->date('as_of_date');
            $table->decimal('opening_cash', 18, 2);
            $table->decimal('closing_cash', 18, 2);
            $table->decimal('depreciation_annual', 18, 2);
            $table->decimal('depreciation_monthly', 18, 2);
            $table->decimal('bpjs_nov_receivable', 18, 2);
            $table->unsignedInteger('ap_vendor_total_count');
            $table->unsignedInteger('ar_customer_total_count');
            $table->boolean('excel_loaded')->default(false);
            $table->string('excel_file_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboard_settings');
    }
};
