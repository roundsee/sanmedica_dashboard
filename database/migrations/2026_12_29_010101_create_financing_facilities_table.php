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
        Schema::create('financing_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('KI BCA');
            $table->decimal('plafon_total', 18, 2);
            $table->decimal('remaining_principal', 18, 2);
            $table->decimal('monthly_principal', 18, 2);
            $table->decimal('stage1_principal', 18, 2);
            $table->decimal('stage2_principal_each', 18, 2);
            $table->decimal('interest_rate', 5, 2)->default(7.50);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financing_facilities');
    }
};
