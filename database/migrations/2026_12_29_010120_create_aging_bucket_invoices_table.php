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
        Schema::create('aging_bucket_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aging_bucket_id')->constrained()->cascadeOnDelete();
            $table->string('party_name');
            $table->string('invoice_no');
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->smallInteger('overdue_days')->nullable();
            $table->unsignedSmallInteger('age_days')->nullable();
            $table->decimal('balance', 18, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aging_bucket_invoices');
    }
};
