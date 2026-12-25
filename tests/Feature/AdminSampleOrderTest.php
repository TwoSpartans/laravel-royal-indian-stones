<?php

namespace Tests\Feature;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Models\SampleOrder;
use App\Models\User;
use App\Support\AdminNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSampleOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_see_or_change_orders(): void
    {
        $order = $this->order('S-1');
        $requests = [['GET', '/admin/sample-orders'], ['GET', '/admin/sample-orders/S-1'], ['PUT', '/admin/sample-orders/S-1'], ['POST', '/admin/sample-orders/bulk']];

        foreach ($requests as [$method, $path]) {
            $this->call($method, $path)->assertRedirect('/admin/login');
        }

        $this->actingAs(User::factory()->create(['is_site_admin' => false]));
        foreach ($requests as [$method, $path]) {
            $this->call($method, $path)->assertForbidden();
        }
        $this->assertSame(SampleOrderStatus::Paid, $order->fresh()->status);
    }

    public function test_orders_can_be_searched_and_filtered(): void
    {
        $this->order('S-1', ['customer_name' => 'Asha Sharma']);
        $this->order('S-2', ['customer_name' => 'Asha Verma', 'status' => SampleOrderStatus::PendingPayment, 'payment_status' => SamplePaymentStatus::Pending]);
        $this->order('S-3', ['customer_name' => 'Ravi Kumar', 'email' => 'ravi@example.com']);

        $this->actingAs(User::factory()->create())
            ->get('/admin/sample-orders?q=asha&status=paid&payment=paid')
            ->assertOk()
            ->assertSee('Asha Sharma')
            ->assertDontSee('Asha Verma')
            ->assertDontSee('Ravi Kumar');
    }

    public function test_the_order_page_shows_everything_needed_to_send_the_samples(): void
    {
        $order = $this->order('S-1', [
            'shipping_address_line_2' => 'Second floor',
            'instructions' => 'Ring the side bell.',
            'billing_same_as_shipping' => false,
            'billing_name' => 'Accounts Team',
            'billing_address_line_1' => '9 Ledger Road',
            'billing_country' => 'GB',
        ]);
        $order->items()->create(['kind' => 'weight', 'product_name' => 'River Pebbles', 'finish' => 'Smooth', 'size_grade_name' => 'Medium', 'weight_kg' => 3, 'pricing_group' => 'weight', 'specification_snapshot' => []]);

        $this->actingAs(User::factory()->create())
            ->get('/admin/sample-orders/S-1')
            ->assertOk()
            ->assertSeeInOrder(['River Pebbles', 'Smooth, Medium', '3 kg'])
            ->assertSee('Second floor')
            ->assertSee('Ring the side bell.')
            ->assertSee('9 Ledger Road');
    }

    public function test_an_update_records_who_changed_what(): void
    {
        $order = $this->order('S-1');
        $admin = User::factory()->create();
        $values = ['status' => 'shipped', 'payment_status' => 'paid', 'tracking_carrier' => 'DHL', 'tracking_number' => '123'];

        $this->actingAs($admin)->put('/admin/sample-orders/S-1', $values)->assertSessionHas('status', 'Sample order updated. The customer is being emailed that it has shipped.');

        $this->assertNotNull($order->fresh()->shipped_at);
        $this->assertDatabaseHas('sample_order_events', [
            'sample_order_id' => $order->id,
            'user_id' => $admin->id,
            'status' => 'shipped',
            'note' => 'Status changed from Paid to Shipped. Tracking set to DHL 123.',
        ]);

        $this->actingAs($admin)->put('/admin/sample-orders/S-1', $values)->assertSessionHas('status', 'Nothing was changed.');
        $this->assertSame(1, $order->events()->count());
    }

    public function test_a_long_tracking_reference_still_fits_the_order_history(): void
    {
        $order = $this->order('S-1');

        $this->actingAs(User::factory()->create())->put('/admin/sample-orders/S-1', [
            'status' => 'shipped',
            'payment_status' => 'refunded',
            'tracking_carrier' => str_repeat('c', 120),
            'tracking_number' => str_repeat('n', 120),
        ])->assertSessionHasNoErrors();

        $this->assertLessThanOrEqual(255, mb_strlen((string) $order->events()->value('note')));
    }

    public function test_bulk_processing_moves_only_paid_orders(): void
    {
        $ready = $this->order('S-1');
        $unpaid = $this->order('S-2', ['status' => SampleOrderStatus::PendingPayment, 'payment_status' => SamplePaymentStatus::Pending]);
        $shipped = $this->order('S-3', ['status' => SampleOrderStatus::Shipped]);

        $this->actingAs(User::factory()->create())
            ->post('/admin/sample-orders/bulk', ['action' => 'processing', 'orders' => [$ready->id, $unpaid->id, $shipped->id]])
            ->assertSessionHas('status', '1 order moved to Processing.')
            ->assertSessionHas('error', '2 orders were not changed. Only paid orders with the status Paid can move to Processing.');

        $this->assertSame(SampleOrderStatus::Processing, $ready->fresh()->status);
        $this->assertSame(SampleOrderStatus::PendingPayment, $unpaid->fresh()->status);
        $this->assertSame(SampleOrderStatus::Shipped, $shipped->fresh()->status);
        $this->assertSame(1, $ready->events()->count());
    }

    public function test_bulk_actions_cannot_cancel_or_mark_orders_paid(): void
    {
        $order = $this->order('S-1', ['status' => SampleOrderStatus::PendingPayment, 'payment_status' => SamplePaymentStatus::Pending]);
        $admin = User::factory()->create();

        foreach (['paid', 'cancelled'] as $action) {
            $this->actingAs($admin)->post('/admin/sample-orders/bulk', ['action' => $action, 'orders' => [$order->id]])->assertSessionHasErrors('action');
        }
        $this->assertSame(SampleOrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_a_refunded_order_is_not_waiting_to_be_prepared(): void
    {
        $this->order('S-1');
        $this->order('S-2', ['payment_status' => SamplePaymentStatus::Refunded]);

        $this->assertSame(1, AdminNavigation::counts()['orders']);
    }

    public function test_the_dashboard_adds_up_recent_paid_orders_only(): void
    {
        $this->order('S-1', ['total' => 100, 'paid_at' => now()->subDay()]);
        $this->order('S-2', ['total' => 50.5, 'paid_at' => now()->subDays(2)]);
        $this->order('S-3', ['total' => 900, 'paid_at' => now()->subDays(40)]);
        $this->order('S-4', ['total' => 700, 'payment_status' => SamplePaymentStatus::Refunded, 'paid_at' => now()->subDay()]);

        $this->actingAs(User::factory()->create())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Paid in the last 30 days', 'USD 150.50', '2 orders']);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function order(string $reference, array $values = []): SampleOrder
    {
        return SampleOrder::query()->create([
            'reference' => $reference,
            'checkout_token' => 'token-'.$reference,
            'status' => SampleOrderStatus::Paid,
            'payment_status' => SamplePaymentStatus::Paid,
            'customer_name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'phone_country_code' => '+44',
            'phone' => '7000000000',
            'country' => 'GB',
            'shipping_address_line_1' => '1 High Street',
            'city' => 'Leeds',
            'postal_code' => 'LS1 1AA',
            'currency' => 'USD',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'pricing_snapshot' => [],
            ...$values,
        ]);
    }
}
