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
        Schema::create('pnl_sub_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index();
            $table->string('name');
            $table->decimal('sep_amount', 18, 2);
            $table->decimal('okt_amount', 18, 2);
            $table->decimal('nov_amount', 18, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pnl_sub_categories');
    }
};
