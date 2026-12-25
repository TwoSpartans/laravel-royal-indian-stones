<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_sizes', function (Blueprint $table) {
            $table->id();
            $table->string('dimensions', 60)->unique();
            $table->decimal('first_price', 10, 2)->nullable();
            $table->decimal('additional_price', 10, 2)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_available')->default(false);
            $table->timestamps();
        });

        Schema::table('sample_cart_items', function (Blueprint $table) {
            $table->foreignId('sample_size_id')->nullable()->after('sample_size_grade_id')->constrained('sample_sizes')->cascadeOnDelete();
        });

        Schema::table('sample_settings', function (Blueprint $table) {
            $table->string('dispatch_time', 120)->nullable()->after('shipping_amount');
            $table->string('refund_note', 255)->nullable()->after('dispatch_time');
        });

        DB::table('sample_settings')->update([
            'dispatch_time' => '5–7 working days',
            'refund_note' => 'Sample orders are non-refundable.',
        ]);
    }

    public function down(): void
    {
        Schema::table('sample_settings', function (Blueprint $table) {
            $table->dropColumn(['dispatch_time', 'refund_note']);
        });
        Schema::table('sample_cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sample_size_id');
        });
        Schema::dropIfExists('sample_sizes');
    }
};
