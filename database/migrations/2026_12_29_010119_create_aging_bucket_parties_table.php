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
        Schema::create('aging_bucket_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aging_bucket_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('invoice_count');
            $table->decimal('total', 18, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aging_bucket_parties');
    }
};
