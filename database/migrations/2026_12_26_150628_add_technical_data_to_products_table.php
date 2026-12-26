<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('thickness')->nullable();
            $table->string('density')->nullable();
            $table->string('water_absorption')->nullable();
            $table->string('compressive_strength')->nullable();
            $table->string('slip_result')->nullable();
            $table->string('test_standard')->nullable();
            $table->date('test_date')->nullable();
            $table->string('data_sheet')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['thickness', 'density', 'water_absorption', 'compressive_strength', 'slip_result', 'test_standard', 'test_date', 'data_sheet']);
        });
    }
};
