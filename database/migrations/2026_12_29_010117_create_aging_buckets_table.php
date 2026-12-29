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
        Schema::create('aging_buckets', function (Blueprint $table) {
            $table->id();
            $table->string('type', 5);
            $table->string('bucket_key', 10);
            $table->string('label');
            $table->string('color', 10);
            $table->decimal('total', 18, 2);
            $table->unsignedInteger('invoice_count');
            $table->unsignedInteger('party_count');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['type', 'bucket_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aging_buckets');
    }
};
