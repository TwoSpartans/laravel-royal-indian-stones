<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('brand_statement');
            $table->string('summary');
            $table->string('phone', 40);
            $table->string('contact_hours')->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('reply_time')->nullable();
            $table->string('minimum_order');
            $table->string('container_quantity');
            $table->string('time_to_port');
            $table->string('payment_standard');
            $table->string('payment_custom');
            $table->string('port');
            $table->string('samples')->nullable();
            $table->string('inspection');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
