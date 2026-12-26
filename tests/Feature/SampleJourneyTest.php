<?php

namespace Tests\Feature;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Mail\SampleOrderPaid;
use App\Mail\SampleOrderReceived;
use App\Mail\SampleOrderShipped;
use App\Models\Category;
use App\Models\Product;
use App\Models\SampleCart;
use App\Models\SampleCartItem;
use App\Models\SampleOrder;
use App\Models\SampleSize;
use App\Models\User;
use App\Services\RazorpayGateway;
use App\Support\SampleDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SampleJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_several_sizes_and_finishes_of_one_stone_are_added_together(): void
    {
        $product = $this->sandstone();
        $size = $this->sellSize('30 × 30 cm', 120, 60);

        $this->postJson('/samples/cart', ['product_id' => $product->id, 'items' => [
            ['finish' => 'Honed', 'quantity' => 2],
            ['finish' => 'Honed', 'sample_size_id' => $size->id, 'quantity' => 1],
            ['finish' => 'Natural', 'sample_size_id' => $size->id, 'quantity' => 1],
        ]])
            ->assertOk()
            ->assertJsonPath('quote.item_count', 4)
            ->assertJsonPath('quote.groups.0.amount', 150)
            ->assertJsonPath('quote.groups.1.amount', 180)
            ->assertJsonPath('quote.total', 330);

        $this->assertDatabaseCount('sample_cart_items', 3);
    }

    /**
     * The live site caches its routes. There the first matching route wins, not the last one.
     */
    public function test_samples_are_added_when_the_routes_are_cached(): void
    {
        $product = $this->sandstone();
        Route::setCompiledRoutes(Route::getRoutes()->compile());

        $this->add($product, 'Honed')->assertJsonPath('quote.item_count', 1);

        $this->assertDatabaseCount('sample_cart_items', 1);
        $this->get('/samples/cart')->assertRedirect('/samples');
    }

    public function test_nothing_is_added_when_one_line_is_wrong(): void
    {
        $product = $this->sandstone();

        $this->postJson('/samples/cart', ['product_id' => $product->id, 'items' => [
            ['finish' => 'Honed', 'quantity' => 1],
            ['finish' => 'Polished', 'quantity' => 1],
        ]])->assertUnprocessable()->assertJsonValidationErrors('items.1.finish');

        $this->assertDatabaseCount('sample_cart_items', 0);
    }

    public function test_a_size_that_is_switched_off_is_not_offered_or_accepted(): void
    {
        $product = $this->sandstone();
        $size = SampleSize::query()->where('dimensions', '30 × 30 cm')->firstOrFail();

        $this->getJson('/samples/products/'.$product->slug)->assertOk()->assertJsonCount(1, 'product.sizes');
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'items' => [
            ['finish' => 'Honed', 'sample_size_id' => $size->id, 'quantity' => 1],
        ]])->assertUnprocessable()->assertJsonValidationErrors('items.0.sample_size_id');
    }

    public function test_the_added_price_is_shown_without_saving_anything(): void
    {
        $product = $this->sandstone();
        $this->add($product, 'Honed');

        $this->postJson('/samples/cart/preview', ['product_id' => $product->id, 'items' => [['finish' => 'Natural', 'quantity' => 2]]])
            ->assertOk()
            ->assertJsonPath('added', 100)
            ->assertJsonPath('total', 200);

        $this->assertDatabaseCount('sample_cart_items', 1);
    }

    public function test_looking_around_does_not_create_a_cart(): void
    {
        $product = $this->sandstone();

        $this->get('/samples')->assertOk()->assertSee($product->name);
        $this->get('/'.$product->slug)->assertOk()->assertSee('Order a Sample');

        $this->assertDatabaseCount('sample_carts', 0);
    }

    public function test_stones_can_be_searched_and_filtered(): void
    {
        $this->sandstone();
        $black = $this->sandstone('Mandana Black Sandstone', ['Polished'], 'Black');
        $this->sandstone('Hidden Red Sandstone', published: false);

        $this->get('/samples')->assertOk()->assertSee('Jodhpur Pink Sandstone')->assertSee($black->name)->assertDontSee('Hidden Red Sandstone');
        foreach (['q=mandana+black', 'colour=black', 'finish=Polished'] as $query) {
            $this->get('/samples?'.$query)->assertOk()->assertSee($black->name)->assertDontSee('Jodhpur Pink Sandstone');
        }
        $this->get('/samples?q=nothing-like-this')->assertOk()->assertSee('No stone matches');
        $this->get('/samples?type=stone-pebbles')->assertOk()->assertSee('No stone matches');
    }

    public function test_the_stone_list_does_not_run_more_queries_for_more_stones(): void
    {
        $this->sandstone();
        $few = $this->queriesFor('/samples');
        foreach (range(1, 12) as $number) {
            $this->sandstone('Extra Stone '.$number);
        }

        $this->assertSame($few, $this->queriesFor('/samples'));
    }

    public function test_a_stone_that_is_withdrawn_stays_visible_and_blocks_the_order(): void
    {
        $product = $this->sandstone();
        $this->add($product, 'Honed');
        $this->saveDetails();
        $product->update(['is_published' => false]);

        $this->get('/samples')->assertOk()->assertSee('This stone is no longer available.');
        $this->post('/samples/review')->assertRedirect('/samples')->assertSessionHas('error');
        $this->assertDatabaseCount('sample_orders', 0);

        $this->deleteJson('/samples/cart/'.SampleCartItem::query()->value('id'))->assertOk()->assertJsonPath('quote.unavailable', []);
    }

    public function test_a_customer_cannot_change_another_customers_samples(): void
    {
        $product = $this->sandstone();
        $cart = SampleCart::query()->create(['token' => 'someone-else']);
        $item = $cart->items()->create(['product_id' => $product->id, 'kind' => 'standard', 'finish' => 'Honed', 'quantity' => 1, 'configuration_key' => 'standard:x']);

        $this->patchJson('/samples/cart/'.$item->id, ['quantity' => 5])->assertNotFound();
        $this->deleteJson('/samples/cart/'.$item->id)->assertNotFound();
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_old_addresses_lead_to_the_new_pages(): void
    {
        $this->get('/samples/cart')->assertRedirect('/samples');
        $this->get('/samples/checkout')->assertRedirect('/samples/details');
        $this->get('/samples/details')->assertRedirect('/samples');
    }

    public function test_each_missing_detail_gets_its_own_message(): void
    {
        $this->add($this->sandstone(), 'Honed');

        $this->post('/samples/details', ['billing_same_as_shipping' => '1'])->assertSessionHasErrors([
            'customer_name' => 'Enter your full name.',
            'email' => 'Enter your email address.',
            'country' => 'Choose the country to deliver to.',
            'shipping_address_line_1' => 'Enter the street address.',
            'city' => 'Enter the town or city.',
            'postal_code' => 'Enter the postal code.',
            'phone_country_code' => 'Enter the country code, such as +44.',
            'phone' => 'Enter a phone number for the courier.',
        ]);
        $this->get('/samples/review')->assertRedirect('/samples/details');
    }

    public function test_details_are_kept_when_the_customer_goes_back_to_the_samples(): void
    {
        $this->add($this->sandstone(), 'Honed');

        $this->post('/samples/details', ['customer_name' => 'Asha Sharma', 'city' => 'Bristol', 'go' => 'samples'])->assertRedirect('/samples');

        $this->get('/samples/details')->assertOk()->assertSee('value="Asha Sharma"', false)->assertSee('value="Bristol"', false);
        $this->post('/samples/review')->assertRedirect('/samples/details');
        $this->assertDatabaseCount('sample_orders', 0);
    }

    public function test_a_hidden_trap_field_stops_automated_orders(): void
    {
        $this->add($this->sandstone(), 'Honed');

        $this->post('/samples/details', $this->details(['website' => 'https://spam.example']))->assertSessionHasErrors('website');
    }

    /**
     * @param  array<string, string>  $address
     */
    #[DataProvider('countryRules')]
    public function test_the_address_rules_follow_the_country(array $address, ?string $missing): void
    {
        $this->add($this->sandstone(), 'Honed');
        $response = $this->post('/samples/details', $this->details($address));

        $missing === null ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors($missing);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string|null}>
     */
    public static function countryRules(): array
    {
        return [
            'no postal code in the United Arab Emirates' => [['country' => 'AE', 'postal_code' => ''], null],
            'postal code needed in the United Kingdom' => [['country' => 'GB', 'postal_code' => ''], 'postal_code'],
            'state needed in the United States' => [['country' => 'US', 'state' => ''], 'state'],
            'state optional in the United Kingdom' => [['country' => 'GB', 'state' => ''], null],
        ];
    }

    public function test_the_order_is_saved_with_its_samples_and_seen_in_the_admin_panel(): void
    {
        $product = $this->sandstone();
        $size = $this->sellSize('60 × 60 cm', 200, 90);
        $this->postJson('/samples/cart', ['product_id' => $product->id, 'items' => [
            ['finish' => 'Honed', 'quantity' => 1],
            ['finish' => 'Natural', 'sample_size_id' => $size->id, 'quantity' => 2],
        ]])->assertOk();
        $this->saveDetails();

        $this->get('/samples/review')->assertOk()->assertSee('14 Harbour Road')->assertSee('60 × 60 cm, Natural')->assertSee('$390');
        $order = $this->place();

        $this->assertSame('390.00', $order->total);
        $this->assertSame(['15 × 15 cm', '60 × 60 cm'], $order->items()->orderBy('id')->pluck('sample_dimensions')->all());
        $this->actingAs(User::factory()->create())->get('/admin/sample-orders/'.$order->reference)
            ->assertOk()
            ->assertSee('Asha Sharma')
            ->assertSee('60 × 60 cm');
    }

    public function test_a_paid_order_is_never_changed_and_only_its_samples_leave_the_selection(): void
    {
        $product = $this->sandstone();
        $this->add($product, 'Honed');
        $this->saveDetails();
        $order = $this->place();
        $this->add($product, 'Natural');
        $order->forceFill(['status' => SampleOrderStatus::Paid, 'payment_status' => SamplePaymentStatus::Paid])->save();

        $this->getJson('/samples/cart/summary')->assertJsonPath('item_count', 1)->assertJsonPath('total', 100);
        $second = $this->place(2);

        $this->assertNotSame($order->id, $second->id);
        $this->assertSame('100.00', $order->fresh()->total);
        $this->assertSame(['Natural'], $second->items()->pluck('finish')->all());
    }

    public function test_paying_an_older_total_is_recorded_and_the_customer_is_told_not_to_pay_again(): void
    {
        $product = $this->sandstone();
        $this->add($product, 'Honed');
        $this->saveDetails();
        $order = $this->place();
        $order->forceFill(['razorpay_order_id' => 'order_old'])->save();
        $this->add($product, 'Natural');
        $this->place();
        $this->mock(RazorpayGateway::class, function ($mock): void {
            $mock->shouldReceive('verifyPaymentSignature')->andReturn(true);
            $mock->shouldReceive('fetchPayment')->andReturn(['id' => 'pay_old', 'amount' => 10000, 'currency' => 'USD', 'status' => 'captured']);
        });

        $response = $this->postJson('/samples/orders/'.$order->reference.'/pay', [
            'razorpay_order_id' => 'order_old',
            'razorpay_payment_id' => 'pay_old',
            'razorpay_signature' => 'good',
        ])->assertUnprocessable()->assertJsonValidationErrors('received');

        $this->assertStringContainsString('Do not pay again', $response->json('errors.received.0'));
        $this->assertSame(SamplePaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(1, $order->events()->where('note', 'like', 'Payment pay_old of USD 100.00 does not match%')->count());
    }

    public function test_an_unpaid_order_never_looks_finished(): void
    {
        $this->add($this->sandstone(), 'Honed');
        $this->saveDetails();
        $order = $this->place();

        $this->get('/samples/orders/'.$order->reference.'/confirmation')
            ->assertOk()
            ->assertSee('Your order is not paid yet')
            ->assertDontSee('Thank you');
    }

    public function test_live_payment_keys_are_refused_outside_the_live_website(): void
    {
        config(['services.razorpay.key' => 'rzp_live_key', 'services.razorpay.secret' => 'secret', 'services.razorpay.mode' => 'live']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Live Razorpay charges are disabled outside production.');
        app(RazorpayGateway::class)->createOrder('RIS-SMP-1', 100, 'USD');
    }

    public function test_the_customer_gets_one_email_for_each_stage(): void
    {
        Mail::fake();
        $product = $this->sandstone();
        $this->add($product, 'Honed');
        $this->saveDetails();
        $order = $this->place();
        $this->add($product, 'Natural');
        $this->place();
        Mail::assertSent(SampleOrderReceived::class, 1);
        Mail::assertNotSent(SampleOrderPaid::class);

        $order->forceFill(['status' => SampleOrderStatus::Paid, 'payment_status' => SamplePaymentStatus::Paid])->save();
        $admin = User::factory()->create();
        foreach (['TRACK-1', 'TRACK-2'] as $number) {
            $this->actingAs($admin)->put('/admin/sample-orders/'.$order->reference, [
                'status' => 'shipped', 'payment_status' => 'paid', 'tracking_carrier' => 'DHL', 'tracking_number' => $number,
            ])->assertSessionHasNoErrors();
        }

        Mail::assertSent(SampleOrderShipped::class, 1);
        Mail::assertSent(SampleOrderShipped::class, fn (SampleOrderShipped $mail): bool => $mail->hasTo('asha@example.com') && str_contains($mail->render(), 'TRACK-1'));
    }

    public function test_a_mail_problem_does_not_stop_the_order(): void
    {
        Event::listen(MessageSending::class, fn () => throw new RuntimeException('The mail server refused the message.'));
        $this->add($this->sandstone(), 'Honed');
        $this->saveDetails();

        $this->assertSame(SampleOrderStatus::PendingPayment, $this->place()->status);
    }

    /**
     * @param  list<string>  $finishes
     */
    private function sandstone(string $name = 'Jodhpur Pink Sandstone', array $finishes = ['Honed', 'Natural'], string $colour = 'Pink', bool $published = true): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'sandstone'],
            ['name' => 'Sandstone', 'description' => 'Sandstone', 'position' => 1],
        );
        SampleDefaults::ensure();

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'color' => $colour,
            'finishes' => $finishes,
            'applications' => ['Paving'],
            'summary' => 'Sandstone.',
            'is_published' => $published,
        ]);
    }

    private function sellSize(string $dimensions, float $first, float $additional): SampleSize
    {
        $size = SampleSize::query()->where('dimensions', $dimensions)->firstOrFail();
        $size->update(['first_price' => $first, 'additional_price' => $additional, 'is_available' => true]);

        return $size;
    }

    private function add(Product $product, string $finish): TestResponse
    {
        return $this->postJson('/samples/cart', ['product_id' => $product->id, 'items' => [['finish' => $finish, 'quantity' => 1]]])->assertOk();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function details(array $overrides = []): array
    {
        return [
            'customer_name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'phone_country_code' => '+44',
            'phone' => '7700900123',
            'country' => 'GB',
            'shipping_address_line_1' => '14 Harbour Road',
            'city' => 'Bristol',
            'postal_code' => 'BS1 4ST',
            'billing_same_as_shipping' => '1',
            ...$overrides,
        ];
    }

    private function saveDetails(): void
    {
        $this->post('/samples/details', $this->details())->assertSessionHasNoErrors()->assertRedirect('/samples/review');
    }

    private function place(int $expectedOrders = 1): SampleOrder
    {
        $this->post('/samples/review')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sample_orders', $expectedOrders);

        return SampleOrder::query()->latest('id')->firstOrFail();
    }

    /**
     * The first visit also runs work left over from creating the test data, so only the second is counted.
     */
    private function queriesFor(string $path): int
    {
        $this->get($path)->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($path)->assertOk();

        return count(DB::getQueryLog());
    }
}
