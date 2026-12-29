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
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('invoice_count');
            $table->decimal('current_amount', 18, 2)->default(0);
            $table->decimal('days_30', 18, 2)->default(0);
            $table->decimal('days_60', 18, 2)->default(0);
            $table->decimal('days_90', 18, 2)->default(0);
            $table->decimal('days_over_90', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2);
            $table->boolean('is_aggregate')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
