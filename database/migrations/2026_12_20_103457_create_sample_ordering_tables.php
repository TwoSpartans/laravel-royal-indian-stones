<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('standard_first_price', 10, 2)->default(100);
            $table->decimal('standard_additional_price', 10, 2)->default(50);
            $table->string('standard_sample_dimensions')->default('10 × 10 cm');
            $table->decimal('weight_base_kg', 8, 2)->default(3);
            $table->decimal('weight_base_price', 10, 2)->default(100);
            $table->decimal('weight_additional_price_per_kg', 10, 2)->default(25);
            $table->decimal('weight_increment_kg', 8, 2)->default(1);
            $table->decimal('weight_max_kg', 8, 2)->default(20);
            $table->boolean('combine_matching_weight_rules')->default(true);
            $table->boolean('shipping_is_free')->default(true);
            $table->string('currency', 3)->default('USD');
            $table->text('variation_disclaimer')->nullable();
            $table->text('weight_piece_disclaimer')->nullable();
            $table->timestamps();
        });

        Schema::create('sample_countries', function (Blueprint $table) {
            $table->id();
            $table->char('iso2', 2)->unique();
            $table->string('name');
            $table->boolean('is_supported')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('category_sample_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('sample_mode', 20)->default('standard');
            $table->boolean('samples_enabled')->default(true);
            $table->string('sample_dimensions')->nullable();
            $table->decimal('standard_first_price', 10, 2)->nullable();
            $table->decimal('standard_additional_price', 10, 2)->nullable();
            $table->decimal('weight_base_kg', 8, 2)->nullable();
            $table->decimal('weight_base_price', 10, 2)->nullable();
            $table->decimal('weight_additional_price_per_kg', 10, 2)->nullable();
            $table->decimal('weight_increment_kg', 8, 2)->nullable();
            $table->decimal('weight_max_kg', 8, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('product_sample_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('samples_enabled')->nullable();
            $table->string('sample_mode', 20)->nullable();
            $table->string('sample_dimensions')->nullable();
            $table->string('sample_image_path')->nullable();
            $table->boolean('representative_material')->default(false);
            $table->decimal('standard_first_price', 10, 2)->nullable();
            $table->decimal('standard_additional_price', 10, 2)->nullable();
            $table->decimal('weight_base_kg', 8, 2)->nullable();
            $table->decimal('weight_base_price', 10, 2)->nullable();
            $table->decimal('weight_additional_price_per_kg', 10, 2)->nullable();
            $table->decimal('weight_increment_kg', 8, 2)->nullable();
            $table->decimal('weight_max_kg', 8, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('sample_size_grades', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('category_size_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sample_size_grade_id')->constrained('sample_size_grades')->cascadeOnDelete();
            $table->decimal('min_dimension', 10, 2)->nullable();
            $table->decimal('max_dimension', 10, 2)->nullable();
            $table->string('measurement_unit', 20)->nullable();
            $table->string('exact_dimensions')->nullable();
            $table->json('finishes')->nullable();
            $table->string('sample_image_path')->nullable();
            $table->decimal('min_weight_kg', 8, 2)->nullable();
            $table->decimal('max_weight_kg', 8, 2)->nullable();
            $table->decimal('weight_increment_kg', 8, 2)->nullable();
            $table->decimal('base_price', 10, 2)->nullable();
            $table->decimal('additional_price_per_kg', 10, 2)->nullable();
            $table->boolean('is_available')->default(false);
            $table->timestamps();
            $table->unique(['category_id', 'sample_size_grade_id']);
        });

        Schema::create('product_size_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sample_size_grade_id')->constrained('sample_size_grades')->cascadeOnDelete();
            $table->decimal('min_dimension', 10, 2)->nullable();
            $table->decimal('max_dimension', 10, 2)->nullable();
            $table->string('measurement_unit', 20)->nullable();
            $table->string('exact_dimensions')->nullable();
            $table->json('finishes')->nullable();
            $table->string('sample_image_path')->nullable();
            $table->decimal('min_weight_kg', 8, 2)->nullable();
            $table->decimal('max_weight_kg', 8, 2)->nullable();
            $table->decimal('weight_increment_kg', 8, 2)->nullable();
            $table->decimal('base_price', 10, 2)->nullable();
            $table->decimal('additional_price_per_kg', 10, 2)->nullable();
            $table->boolean('is_available')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'sample_size_grade_id']);
        });

        Schema::create('sample_carts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->timestamps();
        });

        Schema::create('sample_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('finish')->nullable();
            $table->foreignId('sample_size_grade_id')->nullable()->constrained('sample_size_grades')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->string('configuration_key', 120);
            $table->timestamps();
            $table->unique(['sample_cart_id', 'configuration_key']);
        });

        Schema::create('sample_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('checkout_token', 64)->unique();
            $table->string('status', 30)->default('pending_payment');
            $table->string('payment_status', 30)->default('pending');
            $table->string('customer_name');
            $table->string('company_name')->nullable();
            $table->string('email');
            $table->string('phone_country_code', 8);
            $table->string('phone', 40);
            $table->char('country', 2);
            $table->string('shipping_address_line_1');
            $table->string('shipping_address_line_2')->nullable();
            $table->string('city');
            $table->string('state')->nullable();
            $table->string('postal_code', 20);
            $table->boolean('billing_same_as_shipping')->default(true);
            $table->string('billing_name')->nullable();
            $table->string('billing_address_line_1')->nullable();
            $table->string('billing_address_line_2')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_state')->nullable();
            $table->string('billing_postal_code', 20)->nullable();
            $table->char('billing_country', 2)->nullable();
            $table->text('instructions')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('shipping_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->json('pricing_snapshot');
            $table->string('razorpay_order_id')->nullable()->index();
            $table->string('razorpay_payment_id')->nullable();
            $table->string('tracking_carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sample_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->string('product_name');
            $table->string('product_slug')->nullable();
            $table->string('category_name')->nullable();
            $table->string('image_path')->nullable();
            $table->string('finish')->nullable();
            $table->string('sample_dimensions')->nullable();
            $table->string('size_grade_name')->nullable();
            $table->string('size_range_label')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->string('pricing_group', 80);
            $table->json('specification_snapshot');
            $table->timestamps();
        });

        Schema::create('sample_payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('created');
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('USD');
            $table->string('razorpay_order_id')->nullable()->index();
            $table->string('razorpay_payment_id')->nullable();
            $table->string('razorpay_signature')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sample_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->unsignedInteger('next_number')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_sequences');
        Schema::dropIfExists('sample_order_events');
        Schema::dropIfExists('sample_payment_attempts');
        Schema::dropIfExists('sample_order_items');
        Schema::dropIfExists('sample_orders');
        Schema::dropIfExists('sample_cart_items');
        Schema::dropIfExists('sample_carts');
        Schema::dropIfExists('product_size_grades');
        Schema::dropIfExists('category_size_grades');
        Schema::dropIfExists('sample_size_grades');
        Schema::dropIfExists('product_sample_configs');
        Schema::dropIfExists('category_sample_profiles');
        Schema::dropIfExists('sample_countries');
        Schema::dropIfExists('sample_settings');
    }
};
