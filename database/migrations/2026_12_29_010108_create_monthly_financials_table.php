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
        Schema::create('monthly_financials', function (Blueprint $table) {
            $table->id();
            $table->string('period_key', 10)->unique();
            $table->string('month_label');
            $table->string('short_label', 20);
            $table->string('bank_period_key', 10);
            $table->date('period_date');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->decimal('rev_rj', 18, 2);
            $table->decimal('rev_ri', 18, 2);
            $table->decimal('rev_nonmed', 18, 2);
            $table->decimal('revenue', 18, 2);
            $table->decimal('farmasi_exp', 18, 2);
            $table->decimal('cogs_non_pbf', 18, 2);
            $table->decimal('gross_profit', 18, 2);
            $table->decimal('opex', 18, 2);
            $table->decimal('ebitda', 18, 2);
            $table->decimal('depreciation', 18, 2);
            $table->decimal('ebit', 18, 2);
            $table->decimal('ki_bunga', 18, 2);
            $table->decimal('ki_pokok', 18, 2);
            $table->decimal('ebt', 18, 2);
            $table->decimal('cash_in', 18, 2);
            $table->decimal('out_pbf', 18, 2);
            $table->decimal('out_cogs', 18, 2);
            $table->decimal('out_opex', 18, 2);
            $table->decimal('out_pajak', 18, 2);
            $table->decimal('capex', 18, 2);
            $table->decimal('ki_bank', 18, 2);
            $table->decimal('pt_ssm', 18, 2);
            $table->decimal('cash_out', 18, 2);
            $table->decimal('net_cash', 18, 2);
            $table->decimal('ending_cash', 18, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_financials');
    }
};
