<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('is_published')->default(true);
            $table->boolean('is_client_project')->default(false);
            $table->boolean('client_permission_received')->default(false);
            $table->string('stone')->nullable();
            $table->string('finish')->nullable();
            $table->string('area')->nullable();
            $table->string('country')->nullable();
            $table->string('year', 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'is_client_project', 'client_permission_received', 'stone', 'finish', 'area', 'country', 'year']);
        });
    }
};
