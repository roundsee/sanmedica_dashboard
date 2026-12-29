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
        Schema::create('pnl_sub_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pnl_sub_category_id')->constrained()->cascadeOnDelete();
            $table->date('item_date')->nullable();
            $table->string('description');
            $table->decimal('amount', 18, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pnl_sub_items');
    }
};
