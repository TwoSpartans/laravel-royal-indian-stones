<?php

namespace App\Support;

use App\Enums\EnquiryStatus;
use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Models\Comment;
use App\Models\Enquiry;
use App\Models\SampleOrder;

class AdminNavigation
{
    /**
     * The admin menu in display order. "active" lists the route names that belong to each item.
     *
     * @return list<array{title: string|null, items: list<array{label: string, route: string, icon: string, active: list<string>, count?: string}>}>
     */
    public static function groups(): array
    {
        return [
            ['title' => null, 'items' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'speedometer2', 'active' => ['admin.dashboard']],
            ]],
            ['title' => 'Sales', 'items' => [
                ['label' => 'Inbox', 'route' => 'admin.enquiries', 'icon' => 'inbox', 'active' => ['admin.enquiries', 'admin.enquiries.*', 'admin.inquiries.*'], 'count' => 'inbox'],
                ['label' => 'Sample orders', 'route' => 'admin.sample-orders.index', 'icon' => 'bag-check', 'active' => ['admin.sample-orders.*'], 'count' => 'orders'],
            ]],
            ['title' => 'Catalogue', 'items' => [
                ['label' => 'Products', 'route' => 'admin.products.index', 'icon' => 'box-seam', 'active' => ['admin.products.*']],
                ['label' => 'Categories', 'route' => 'admin.categories.index', 'icon' => 'grid', 'active' => ['admin.categories.*']],
                ['label' => 'PDF catalogues', 'route' => 'admin.catalogues.index', 'icon' => 'file-earmark-pdf', 'active' => ['admin.catalogues.*']],
            ]],
            ['title' => 'Samples', 'items' => [
                ['label' => 'Pricing and shipping', 'route' => 'admin.sample-settings.edit', 'icon' => 'sliders', 'active' => ['admin.sample-settings.*']],
                ['label' => 'Sample products', 'route' => 'admin.sample-products.index', 'icon' => 'layers', 'active' => ['admin.sample-products.*', 'admin.sample-categories.*']],
                ['label' => 'Sample sizes', 'route' => 'admin.sample-sizes.index', 'icon' => 'aspect-ratio', 'active' => ['admin.sample-sizes.*']],
                ['label' => 'Size grades', 'route' => 'admin.sample-grades.index', 'icon' => 'rulers', 'active' => ['admin.sample-grades.*']],
            ]],
            ['title' => 'Website', 'items' => [
                ['label' => 'Company and trade terms', 'route' => 'admin.company.edit', 'icon' => 'building', 'active' => ['admin.company.*']],
                ['label' => 'Home page', 'route' => 'admin.home.edit', 'icon' => 'house', 'active' => ['admin.home.*']],
                ['label' => 'Applications and projects', 'route' => 'admin.projects.index', 'icon' => 'images', 'active' => ['admin.projects.*']],
                ['label' => 'Blog page', 'route' => 'admin.journal.edit', 'icon' => 'newspaper', 'active' => ['admin.journal.*']],
            ]],
            ['title' => 'Blog', 'items' => [
                ['label' => 'Articles', 'route' => 'admin.posts.index', 'icon' => 'journal-text', 'active' => ['admin.posts.*']],
                ['label' => 'Blog topics', 'route' => 'admin.post-categories.index', 'icon' => 'tags', 'active' => ['admin.post-categories.*']],
                ['label' => 'Blog authors', 'route' => 'admin.post-authors.index', 'icon' => 'person', 'active' => ['admin.post-authors.*']],
                ['label' => 'Comments', 'route' => 'admin.comments.index', 'icon' => 'chat-left-text', 'active' => ['admin.comments.*'], 'count' => 'comments'],
            ]],
            ['title' => 'Marketing', 'items' => [
                ['label' => 'Newsletter', 'route' => 'admin.newsletter', 'icon' => 'envelope-paper', 'active' => ['admin.newsletter', 'admin.newsletter.*']],
                ['label' => 'SEO warnings', 'route' => 'admin.outreach.index', 'icon' => 'exclamation-diamond', 'active' => ['admin.outreach.index', 'admin.outreach.warnings.*']],
                ['label' => 'Outreach', 'route' => 'admin.outreach.mentions.index', 'icon' => 'megaphone', 'active' => ['admin.outreach.mentions.*', 'admin.outreach.profiles.*', 'admin.outreach.topics.*']],
                ['label' => 'Sitemap', 'route' => 'admin.sitemap.index', 'icon' => 'diagram-3', 'active' => ['admin.sitemap.*']],
            ]],
        ];
    }

    /**
     * Work waiting for somebody, shown beside the menu items.
     *
     * @return array{inbox: int, messages: int, inquiries: int, orders: int, comments: int}
     */
    public static function counts(): array
    {
        $messages = Enquiry::query()->messages()->where('status', EnquiryStatus::New)->count();
        $inquiries = Enquiry::query()->bulk()->where('status', EnquiryStatus::New)->count();

        return [
            'inbox' => $messages + $inquiries,
            'messages' => $messages,
            'inquiries' => $inquiries,
            'orders' => SampleOrder::query()->where('status', SampleOrderStatus::Paid)->where('payment_status', SamplePaymentStatus::Paid)->count(),
            'comments' => Comment::query()->where('approved', false)->count(),
        ];
    }
}
