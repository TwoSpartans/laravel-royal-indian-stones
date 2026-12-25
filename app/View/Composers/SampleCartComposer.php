<?php

namespace App\View\Composers;

use App\Services\SampleCartService;
use Illuminate\View\View;

class SampleCartComposer
{
    public function __construct(private SampleCartService $carts) {}

    public function compose(View $view): void
    {
        $count = 0;
        if (request()->hasSession()) {
            try {
                $count = (int) $this->carts->quote(request())['item_count'];
            } catch (\Throwable) {
                $count = 0;
            }
        }

        $view->with('sampleCartCount', $count);
    }
}
