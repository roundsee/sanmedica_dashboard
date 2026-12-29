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
        Schema::create('cashflow_assumptions', function (Blueprint $table) {
            $table->id();
            $table->decimal('in_ops', 18, 2);
            $table->decimal('variable_pbf', 18, 2);
            $table->decimal('variable_cogs', 18, 2);
            $table->decimal('fixed_opex', 18, 2);
            $table->decimal('fixed_tax', 18, 2);
            $table->decimal('ki_principal', 18, 2);
            $table->decimal('ki_interest_flat', 18, 2);
            $table->decimal('ki_total_flat', 18, 2);
            $table->decimal('discretionary_capex', 18, 2);
            $table->decimal('discretionary_ssm', 18, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cashflow_assumptions');
    }
};
