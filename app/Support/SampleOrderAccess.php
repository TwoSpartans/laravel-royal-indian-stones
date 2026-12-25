<?php

namespace App\Support;

use App\Models\SampleOrder;
use Illuminate\Http\Request;

class SampleOrderAccess
{
    public const SESSION_KEY = 'sample_accessible_orders';

    public function remember(Request $request, SampleOrder $order): void
    {
        $orders = $request->session()->get(self::SESSION_KEY, []);
        if (! is_array($orders)) {
            $orders = [];
        }

        $orders[$order->reference] = true;
        $request->session()->put(self::SESSION_KEY, $orders);
        $request->session()->put('sample_order_reference', $order->reference);
    }

    public function allows(Request $request, SampleOrder $order): bool
    {
        $orders = $request->session()->get(self::SESSION_KEY, []);
        if (is_array($orders) && isset($orders[$order->reference])) {
            return true;
        }

        return $request->session()->get('sample_order_reference') === $order->reference;
    }
}
