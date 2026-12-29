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
        Schema::create('ki_schedule_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financing_facility_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('month_label');
            $table->string('short_label', 20);
            $table->unsignedTinyInteger('days');
            $table->decimal('pokok', 18, 2);
            $table->decimal('bunga_exact', 18, 2);
            $table->decimal('bunga_flat', 18, 2);
            $table->decimal('bunga_t1', 18, 2);
            $table->decimal('bunga_t2_each', 18, 2);
            $table->decimal('sisa_pokok', 18, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ki_schedule_rows');
    }
};
