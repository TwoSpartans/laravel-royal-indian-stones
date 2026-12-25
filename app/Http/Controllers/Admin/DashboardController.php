<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SamplePaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Product;
use App\Models\SampleOrder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const SALES_DAYS = 30;

    public function index(): View
    {
        $sales = SampleOrder::query()
            ->where('payment_status', SamplePaymentStatus::Paid)
            ->where('paid_at', '>=', now()->subDays(self::SALES_DAYS))
            ->toBase()
            ->selectRaw('currency, count(*) as orders, sum(total) as total')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();

        return view('admin.dashboard', [
            'productCount' => Product::query()->count(),
            'hiddenProductCount' => Product::query()->where('is_published', false)->count(),
            'productsWithoutPhotos' => Product::query()->whereDoesntHave('images')->count(),
            'messageCount' => Enquiry::query()->messages()->count(),
            'inquiryCount' => Enquiry::query()->bulk()->count(),
            'subscriberCount' => NewsletterSubscriber::query()->count(),
            'postCount' => Post::query()->count(),
            'recentEnquiries' => Enquiry::query()->latest()->latest('id')->limit(6)->get(),
            'recentOrders' => SampleOrder::query()->latest()->latest('id')->limit(6)->get(),
            'recentPosts' => Post::query()->latest('published_on')->latest()->limit(5)->get(),
            'sales' => $sales,
            'salesDays' => self::SALES_DAYS,
        ]);
    }
}
