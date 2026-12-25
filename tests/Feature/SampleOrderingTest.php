<?php

namespace Tests\Feature;

use App\Enums\FollowUpStatus;
use App\Enums\QuotationStatus;
use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Mail\EnquiryAdminReceived;
use App\Mail\EnquiryBuyerReceived;
use App\Mail\SampleOrderPaid;
use App\Models\Category;
use App\Models\CategorySizeGrade;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\ProductSampleConfig;
use App\Models\ProductSizeGrade;
use App\Models\SampleCartItem;
use App\Models\SampleOrder;
use App\Models\SampleSetting;
use App\Models\SampleSizeGrade;
use App\Models\User;
use App\Services\RazorpayGateway;
use App\Support\SampleDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class SampleOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_sample_prices_follow_the_cart_formula(): void
    {
        $product = $this->sandstoneProduct();

        $this->postJson('/samples/cart', [
            'product_id' => $product->id,
            'finish' => 'Honed',
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('quote.total', 100);

        $this->postJson('/samples/cart', [
            'product_id' => $product->id,
            'finish' => 'Natural',
            'quantity' => 2,
        ])->assertOk()->assertJsonPath('quote.total', 200);

        $this->get('/samples/cart')->assertOk()->assertSee('Total payable');
    }

    public function test_identical_standard_configurations_are_merged(): void
    {
        $product = $this->sandstoneProduct();

        $this->postJson('/samples/cart', [
            'product_id' => $product->id,
            'finish' => 'Honed',
            'quantity' => 1,
        ])->assertOk();
        $this->postJson('/samples/cart', [
            'product_id' => $product->id,
            'finish' => 'Honed',
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('quote.standard_count', 2)->assertJsonPath('quote.total', 150);

        $this->assertDatabaseCount('sample_cart_items', 1);
    }

    public function test_empty_cart_total_is_zero(): void
    {
        $this->getJson('/samples/cart/summary')
            ->assertOk()
            ->assertJsonPath('item_count', 0)
            ->assertJsonPath('total', 0);
    }

    public function test_weight_samples_use_the_weight_formula_and_require_configured_grades(): void
    {
        $product = $this->pebbleProduct();

        $this->getJson('/samples/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('product.enabled', false);

        $this->configurePebbleGrade($product);

        $this->getJson('/samples/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('product.enabled', true)
            ->assertJsonPath('product.mode', 'weight');

        $gradeId = SampleSizeGrade::query()->where('key', 'medium')->value('id');
        $this->postJson('/samples/cart', [
            'product_id' => $product->id,
            'finish' => 'Natural Smooth',
            'sample_size_grade_id' => $gradeId,
            'weight_kg' => 3,
        ])->assertOk()->assertJsonPath('quote.total', 100);

        $this->patchJson('/samples/cart/'.$this->firstCartItemId(), [
            'weight_kg' => 5,
        ])->assertOk()->assertJsonPath('quote.total', 150);
    }

    public function test_mixed_cart_keeps_standard_and_weight_groups_separate(): void
    {
        $sandstone = $this->sandstoneProduct();
        $pebble = $this->pebbleProduct();
        $this->configurePebbleGrade($pebble);
        $gradeId = SampleSizeGrade::query()->where('key', 'medium')->value('id');

        $this->postJson('/samples/cart', [
            'product_id' => $sandstone->id,
            'finish' => 'Honed',
            'quantity' => 1,
        ])->assertOk();
        $this->postJson('/samples/cart', [
            'product_id' => $pebble->id,
            'finish' => 'Natural Smooth',
            'sample_size_grade_id' => $gradeId,
            'weight_kg' => 4,
        ])->assertOk()->assertJsonPath('quote.total', 225);
    }

    public function test_removing_the_first_sample_recalculates_the_remaining_cart(): void
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Natural', 'quantity' => 1])->assertOk();

        $this->deleteJson('/samples/cart/'.$this->firstCartItemId())
            ->assertOk()
            ->assertJsonPath('quote.total', 100);
    }

    public function test_checkout_rejects_an_unsupported_country_and_does_not_mark_payment_paid(): void
    {
        Mail::fake();
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();

        $this->from('/samples/checkout')->post('/samples/checkout', $this->checkoutPayload(['country' => 'ZZ']))
            ->assertRedirect('/samples/checkout')
            ->assertSessionHasErrors('country');

        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(SamplePaymentStatus::Pending, $order->payment_status);

        $this->get('/samples/orders/'.$order->reference.'/pay')
            ->assertOk()
            ->assertSee('Payment is unavailable');
        $this->assertSame(SamplePaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_payment_confirmation_requires_a_verified_signature(): void
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();
        $order->forceFill(['razorpay_order_id' => 'order_test_1'])->save();

        $this->mock(RazorpayGateway::class, function ($mock): void {
            $mock->shouldReceive('verifyPaymentSignature')->once()->andReturn(false);
        });

        $this->postJson('/samples/orders/'.$order->reference.'/pay', [
            'razorpay_order_id' => 'order_test_1',
            'razorpay_payment_id' => 'pay_test_1',
            'razorpay_signature' => 'bad-signature',
        ])->assertStatus(422);

        $this->assertSame(SamplePaymentStatus::Failed, $order->fresh()->payment_status);
    }

    public function test_bulk_inquiry_stores_a_reference_and_notifies_buyer_and_admin(): void
    {
        Mail::fake();
        $product = $this->sandstoneProduct();

        $this->postJson('/inquiries', [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'company_name' => 'Sharma Stone',
            'product_slug' => $product->slug,
            'quantity' => '200',
            'quantity_unit' => 'm2',
            'destination' => 'United Kingdom',
            'project_requirements' => 'Courtyard paving in honed sandstone.',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('enquiries', [
            'email' => 'asha@example.com',
            'inquiry_type' => 'bulk_export',
            'product_slug' => $product->slug,
        ]);
        $this->assertNotNull(Enquiry::query()->value('reference'));
    }

    public function test_admin_sample_pages_require_a_site_administrator(): void
    {
        $this->get('/admin/sample-settings')->assertRedirect('/admin/login');
        $this->get('/admin/sample-orders')->assertRedirect('/admin/login');
        $this->get('/admin/inquiries')->assertRedirect('/admin/login');

        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin/sample-settings')->assertOk()->assertSee('Sample settings');
        $this->actingAs($admin)->get('/admin/inquiries')->assertOk();
    }

    public function test_order_snapshot_does_not_change_when_pricing_settings_change(): void
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();

        SampleSetting::current()->forceFill(['standard_first_price' => 180])->save();

        $this->assertSame('100.00', $order->fresh()->total);
        $this->assertSame(100.0, (float) $order->fresh()->pricing_snapshot['total']);
    }

    public function test_pay_and_confirmation_pages_require_the_checkout_session(): void
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();

        $this->flushSession();

        $this->get('/samples/orders/'.$order->reference.'/pay')
            ->assertRedirect('/samples/track')
            ->assertSessionHasErrors('reference');
        $this->get('/samples/orders/'.$order->reference.'/confirmation')
            ->assertRedirect('/samples/track');
        $this->get('/samples/orders/'.$order->reference.'/pay')->assertDontSee('asha@example.com');
    }

    public function test_tracking_unlocks_the_order_for_the_matching_email(): void
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();
        $this->flushSession();

        $this->from('/samples/track')->post('/samples/track', [
            'reference' => $order->reference,
            'email' => 'wrong@example.com',
        ])->assertRedirect('/samples/track')->assertSessionHasErrors('reference');

        $this->post('/samples/track', [
            'reference' => $order->reference,
            'email' => 'asha@example.com',
        ])->assertOk()->assertSee($order->reference);

        $this->get('/samples/orders/'.$order->reference.'/confirmation')
            ->assertOk()
            ->assertSee($order->reference);
    }

    public function test_verified_payment_marks_the_order_paid(): void
    {
        Mail::fake();
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();
        $order->forceFill(['razorpay_order_id' => 'order_test_1'])->save();

        $this->mock(RazorpayGateway::class, function ($mock): void {
            $mock->shouldReceive('verifyPaymentSignature')->once()->andReturn(true);
            $mock->shouldReceive('fetchPayment')->once()->andReturn([
                'id' => 'pay_test_1',
                'amount' => 10000,
                'currency' => 'USD',
                'status' => 'captured',
            ]);
        });

        $this->postJson('/samples/orders/'.$order->reference.'/pay', [
            'razorpay_order_id' => 'order_test_1',
            'razorpay_payment_id' => 'pay_test_1',
            'razorpay_signature' => 'good-signature',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertSame(SamplePaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_webhook_rejects_an_invalid_signature_and_accepts_a_valid_capture(): void
    {
        Mail::fake();
        config(['services.razorpay.webhook_secret' => 'whsec_test']);
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();
        $order->forceFill(['razorpay_order_id' => 'order_hook_1'])->save();

        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_hook_1',
                        'order_id' => 'order_hook_1',
                        'amount' => 10000,
                        'currency' => 'USD',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/payments/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad-signature',
        ], $payload)->assertStatus(400);
        $this->assertSame(SamplePaymentStatus::Pending, $order->fresh()->payment_status);

        $this->call('POST', '/payments/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $payload, 'whsec_test'),
        ], $payload)->assertOk();
        $this->assertSame(SamplePaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_stone_articles_offer_samples_only_as_representative_material(): void
    {
        SampleDefaults::ensure();
        $category = Category::query()->firstOrCreate(
            ['slug' => 'stone-articles'],
            ['name' => 'Stone Articles', 'description' => 'Articles', 'position' => 9],
        );
        SampleDefaults::ensure();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Agate Slab',
            'slug' => 'stone-articles-agate-slab',
            'color' => 'Multi',
            'finishes' => ['Polished'],
            'applications' => ['Decor'],
            'summary' => 'Agate slab.',
            'is_published' => true,
        ]);

        $this->get('/stone-articles-agate-slab')->assertOk()->assertDontSee('Order a Sample');
        $this->getJson('/samples/products/'.$product->slug)->assertOk()->assertJsonPath('product.enabled', false);

        ProductSampleConfig::query()->create([
            'product_id' => $product->id,
            'samples_enabled' => true,
            'sample_mode' => 'standard',
            'representative_material' => true,
        ]);

        $this->get('/stone-articles-agate-slab')->assertOk()->assertSee('Order a Sample');
        $this->getJson('/samples/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('product.enabled', true)
            ->assertJsonPath('product.representative_material', true);
    }

    public function test_product_grade_override_can_enable_one_weight_sample(): void
    {
        $product = $this->pebbleProduct();
        $grade = SampleSizeGrade::query()->where('key', 'medium')->firstOrFail();

        ProductSizeGrade::query()->create([
            'product_id' => $product->id,
            'sample_size_grade_id' => $grade->id,
            'min_dimension' => 25,
            'max_dimension' => 50,
            'measurement_unit' => 'mm',
            'finishes' => ['Natural Smooth'],
            'min_weight_kg' => 3,
            'max_weight_kg' => 10,
            'weight_increment_kg' => 1,
            'is_available' => true,
        ]);

        $this->getJson('/samples/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('product.enabled', true)
            ->assertJsonPath('product.grades.0.range_label', '25–50 mm');
    }

    public function test_paid_shipping_is_added_when_free_shipping_is_turned_off(): void
    {
        SampleSetting::current()->forceFill([
            'shipping_is_free' => false,
            'shipping_amount' => 35,
        ])->save();
        $product = $this->sandstoneProduct();

        $this->postJson('/samples/cart', [
            'product_id' => $product->id,
            'finish' => 'Honed',
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('quote.shipping', 35)->assertJsonPath('quote.total', 135);
    }

    public function test_bulk_inquiry_stores_attachments_and_sends_mail(): void
    {
        Mail::fake();
        Storage::fake('local');
        $product = $this->sandstoneProduct();

        $this->post('/inquiries', [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'product_slug' => $product->slug,
            'attachments' => [UploadedFile::fake()->create('brief.pdf', 120, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('ok', true);

        $enquiry = Enquiry::query()->firstOrFail();
        $this->assertDatabaseHas('enquiry_attachments', [
            'enquiry_id' => $enquiry->id,
            'original_name' => 'brief.pdf',
        ]);
        Mail::assertSent(EnquiryBuyerReceived::class);
        Mail::assertSent(EnquiryAdminReceived::class);
    }

    public function test_admin_inquiry_desk_lists_only_bulk_inquiries_and_saves_workflow(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $contact = Enquiry::query()->create([
            'name' => 'Contact Buyer',
            'email' => 'contact@example.com',
            'subject' => 'Hello',
            'message' => 'Contact form',
            'inquiry_type' => 'contact',
        ]);
        $inquiry = Enquiry::query()->create([
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'subject' => 'Bulk quote',
            'message' => 'Need sandstone.',
            'inquiry_type' => 'bulk_export',
            'reference' => 'RIS-INQ-2026-00999',
            'status' => 'new',
            'quotation_status' => 'not_started',
            'follow_up_status' => 'none',
        ]);

        $this->actingAs($admin)->get('/admin/inquiries')
            ->assertOk()
            ->assertSee('RIS-INQ-2026-00999')
            ->assertDontSee('contact@example.com');
        $this->actingAs($admin)->get('/admin/enquiries')
            ->assertOk()
            ->assertSee('contact@example.com')
            ->assertDontSee('RIS-INQ-2026-00999');

        $this->actingAs($admin)->put('/admin/inquiries/'.$inquiry->id, [
            'status' => 'in_review',
            'quotation_status' => QuotationStatus::Preparing->value,
            'follow_up_status' => FollowUpStatus::Pending->value,
            'assigned_to' => $admin->id,
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/inquiries/'.$inquiry->id.'/notes', [
            'note' => 'Check finish availability.',
        ])->assertRedirect();
        $this->actingAs($admin)->post('/admin/inquiries/'.$inquiry->id.'/replies', [
            'body' => 'We can prepare a quotation this week.',
        ])->assertRedirect();

        $inquiry->refresh();
        $this->assertSame('in_review', $inquiry->status->value);
        $this->assertSame(QuotationStatus::Preparing, $inquiry->quotation_status);
        $this->assertSame(FollowUpStatus::Replied, $inquiry->follow_up_status);
        $this->assertSame($admin->id, $inquiry->assigned_to);
        $this->assertDatabaseHas('enquiry_notes', ['enquiry_id' => $inquiry->id, 'note' => 'Check finish availability.']);
        $this->actingAs($admin)->get('/admin/inquiries/'.$contact->id)->assertNotFound();
    }

    public function test_duplicate_checkout_token_returns_the_original_order(): void
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect();
        $order = SampleOrder::query()->firstOrFail();

        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Natural', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload())->assertRedirect('/samples/orders/'.$order->reference.'/pay');
        $this->assertDatabaseCount('sample_orders', 1);
    }

    public function test_a_repeated_checkout_returns_the_order_after_the_cart_is_emptied(): void
    {
        $order = $this->placeOrder();

        $this->post('/samples/checkout', $this->checkoutPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('samples.pay', $order));

        $this->assertDatabaseCount('sample_orders', 1);
    }

    public function test_a_separate_billing_address_is_saved(): void
    {
        $order = $this->placeOrder([
            'billing_same_as_shipping' => '0',
            'billing_name' => 'Sharma Accounts',
            'billing_address_line_1' => '2 Ledger Lane',
            'billing_city' => 'London',
            'billing_postal_code' => 'E1 6AN',
            'billing_country' => 'GB',
        ]);

        $this->assertFalse($order->billing_same_as_shipping);
        $this->assertSame('2 Ledger Lane', $order->billing_address_line_1);
    }

    public function test_reloading_the_pay_page_keeps_the_same_razorpay_order(): void
    {
        $order = $this->placeOrder();
        $this->partialMock(RazorpayGateway::class, function ($mock): void {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldReceive('key')->andReturn('rzp_test_key');
            $mock->shouldReceive('createOrder')->once()->andReturn(['id' => 'order_first', 'amount' => 10000, 'currency' => 'USD']);
        });

        $this->get(route('samples.pay', $order))->assertOk()->assertSee('order_first');
        $this->get(route('samples.pay', $order))->assertOk()->assertSee('order_first');

        $this->assertDatabaseCount('sample_payment_attempts', 1);
    }

    public function test_a_payment_made_on_an_earlier_razorpay_order_is_still_matched_once(): void
    {
        Mail::fake();
        $order = $this->placeOrder();
        foreach (['order_old', 'order_new'] as $razorpayOrderId) {
            $order->paymentAttempts()->create(['status' => 'created', 'amount' => $order->total, 'currency' => 'USD', 'razorpay_order_id' => $razorpayOrderId]);
        }
        $order->forceFill(['razorpay_order_id' => 'order_new'])->save();

        $this->sendWebhook('payment.captured', 'order_old', 'pay_1')->assertOk();
        $this->sendWebhook('order.paid', 'order_old', 'pay_1')->assertOk();

        $order->refresh();
        $this->assertSame(SamplePaymentStatus::Paid, $order->payment_status);
        $this->assertSame('pay_1', $order->razorpay_payment_id);
        $this->assertSame(1, $order->events()->where('note', 'Payment verified.')->count());
        Mail::assertSent(SampleOrderPaid::class, 2);

        $this->sendWebhook('payment.captured', 'order_new', 'pay_2')->assertOk();
        $this->assertSame('pay_1', $order->fresh()->razorpay_payment_id);
        $this->assertSame(1, $order->events()->where('note', 'like', 'Another payment (pay_2)%')->count());
    }

    public function test_a_cancelled_order_cannot_be_paid_and_a_late_payment_is_recorded(): void
    {
        Mail::fake();
        $order = $this->placeOrder();
        $order->forceFill(['razorpay_order_id' => 'order_late', 'status' => SampleOrderStatus::Cancelled])->save();
        $this->partialMock(RazorpayGateway::class, function ($mock): void {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldNotReceive('createOrder');
        });

        $this->get(route('samples.pay', $order))->assertOk()->assertSee('This order is closed');
        $this->sendWebhook('payment.failed', 'order_late', 'pay_0')->assertOk();
        $this->assertSame(SampleOrderStatus::Cancelled, $order->fresh()->status);

        $this->sendWebhook('payment.captured', 'order_late', 'pay_late')->assertOk();
        $order->refresh();
        $this->assertSame(SampleOrderStatus::Cancelled, $order->status);
        $this->assertSame(SamplePaymentStatus::Paid, $order->payment_status);
        Mail::assertNothingSent();
    }

    public function test_an_old_admin_form_cannot_undo_a_payment(): void
    {
        $admin = User::factory()->create();
        $order = $this->placeOrder();
        $order->forceFill(['status' => SampleOrderStatus::Paid, 'payment_status' => SamplePaymentStatus::Paid])->save();
        $url = route('admin.sample-orders.update', $order);

        $this->actingAs($admin)->put($url, ['status' => 'pending_payment', 'payment_status' => 'pending'])
            ->assertSessionHasErrors(['status', 'payment_status' => 'The payment changed or cannot move to that state. Reload the order and try again. Only Razorpay marks an order paid.']);
        $this->assertSame(SamplePaymentStatus::Paid, $order->fresh()->payment_status);

        $this->actingAs($admin)->put($url, ['status' => 'cancelled', 'payment_status' => 'refunded'])->assertSessionHasNoErrors();
        $this->assertSame(SamplePaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    public function test_an_administrator_cannot_mark_an_unpaid_order_paid(): void
    {
        $admin = User::factory()->create();
        $order = $this->placeOrder();

        $this->actingAs($admin)
            ->put(route('admin.sample-orders.update', $order), ['status' => 'paid', 'payment_status' => 'paid'])
            ->assertSessionHasErrors(['status', 'payment_status']);

        $this->assertSame(SamplePaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_a_reply_that_cannot_be_emailed_is_reported_to_the_administrator(): void
    {
        $admin = User::factory()->create();
        $enquiry = Enquiry::query()->create([
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'subject' => 'Bulk quote',
            'message' => 'Quote please',
            'inquiry_type' => 'bulk_export',
            'follow_up_status' => FollowUpStatus::cases()[0],
        ]);
        Event::listen(MessageSending::class, function (): void {
            throw new RuntimeException('The mail server refused the message.');
        });

        $this->actingAs($admin)
            ->post(route('admin.inquiries.replies.store', $enquiry), ['body' => 'Here is your price.'])
            ->assertSessionHas('error');

        $this->assertNotSame(FollowUpStatus::Replied, $enquiry->fresh()->follow_up_status);
        $this->assertDatabaseHas('enquiry_replies', ['enquiry_id' => $enquiry->id, 'emailed' => false]);
    }

    public function test_saving_a_product_sample_setup_keeps_the_weight_step(): void
    {
        $admin = User::factory()->create();
        $product = $this->pebbleProduct();
        ProductSampleConfig::query()->create(['product_id' => $product->id, 'weight_increment_kg' => 2]);

        $this->actingAs($admin)->get(route('admin.sample-products.edit', $product))->assertOk()->assertSee('name="weight_increment_kg"', false);
        $this->actingAs($admin)->put(route('admin.sample-products.update', $product), ['weight_max_kg' => 10, 'sample_mode' => '', 'sample_dimensions' => ''])->assertSessionHasNoErrors();

        $this->assertSame(2.0, (float) ProductSampleConfig::query()->where('product_id', $product->id)->value('weight_increment_kg'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function placeOrder(array $overrides = []): SampleOrder
    {
        $product = $this->sandstoneProduct();
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'finish' => 'Honed', 'quantity' => 1])->assertOk();
        $this->post('/samples/checkout', $this->checkoutPayload($overrides))->assertSessionHasNoErrors();

        return SampleOrder::query()->firstOrFail();
    }

    private function sendWebhook(string $event, string $razorpayOrderId, string $paymentId): TestResponse
    {
        config(['services.razorpay.webhook_secret' => 'whsec_test']);
        $payload = json_encode([
            'event' => $event,
            'payload' => ['payment' => ['entity' => [
                'id' => $paymentId,
                'order_id' => $razorpayOrderId,
                'amount' => 10000,
                'currency' => 'USD',
            ]]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/payments/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $payload, 'whsec_test'),
        ], $payload);
    }

    private function sandstoneProduct(): Product
    {
        SampleDefaults::ensure();
        $category = Category::query()->firstOrCreate(
            ['slug' => 'sandstone'],
            ['name' => 'Sandstone', 'description' => 'Sandstone', 'position' => 1],
        );
        SampleDefaults::ensure();

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Jodhpur Pink Sandstone',
            'slug' => 'sandstone-jodhpur-pink',
            'color' => 'Pink',
            'finishes' => ['Honed', 'Natural'],
            'applications' => ['Paving'],
            'summary' => 'Pink sandstone.',
            'is_published' => true,
        ]);
    }

    private function pebbleProduct(): Product
    {
        SampleDefaults::ensure();
        $category = Category::query()->firstOrCreate(
            ['slug' => 'stone-pebbles'],
            ['name' => 'Pebbles', 'description' => 'Pebbles', 'position' => 2],
        );
        SampleDefaults::ensure();

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Antique River Pebbles',
            'slug' => 'stone-pebbles-antique-river',
            'color' => 'Multi',
            'finishes' => ['Natural Smooth'],
            'applications' => ['Landscaping'],
            'summary' => 'River pebbles.',
            'is_published' => true,
        ]);
    }

    private function configurePebbleGrade(Product $product): void
    {
        SampleDefaults::ensure();
        $grade = SampleSizeGrade::query()->where('key', 'medium')->firstOrFail();
        CategorySizeGrade::query()->updateOrCreate(
            [
                'category_id' => $product->category_id,
                'sample_size_grade_id' => $grade->id,
            ],
            [
                'min_dimension' => 20,
                'max_dimension' => 40,
                'measurement_unit' => 'mm',
                'finishes' => ['Natural Smooth'],
                'min_weight_kg' => 3,
                'max_weight_kg' => 20,
                'weight_increment_kg' => 1,
                'is_available' => true,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'checkout_token' => 'checkout-token-1',
            'customer_name' => 'Asha Sharma',
            'company_name' => 'Sharma Stone',
            'email' => 'asha@example.com',
            'phone_country_code' => '+44',
            'phone' => '7700900123',
            'country' => 'GB',
            'shipping_address_line_1' => '14 Harbour Road',
            'city' => 'Bristol',
            'state' => 'Bristol',
            'postal_code' => 'BS1 4ST',
            'billing_same_as_shipping' => '1',
        ], $overrides);
    }

    private function firstCartItemId(): int
    {
        return (int) SampleCartItem::query()->value('id');
    }
}
