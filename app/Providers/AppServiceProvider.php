<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Faq;
use App\Models\HomeImage;
use App\Models\HomeSection;
use App\Models\JournalMedia;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostAuthor;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Project;
use App\Observers\SitemapObserver;
use App\Services\Sitemap\SitemapRefresher;
use App\View\Composers\AdminShellComposer;
use App\View\Composers\SampleCartComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AdminShellComposer::class);
        $this->app->singleton(SitemapRefresher::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->trustConfiguredProxies();

        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = Str::lower($request->string('email')->toString());

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('comments', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('samples-cart', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('samples-preview', function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('samples-checkout', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('samples-track', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('portal-login', function (Request $request): Limit {
            $signedInId = $request->user()?->getAuthIdentifier();
            if ($signedInId !== null) {
                return Limit::perMinute(5)->by('user|'.$signedInId);
            }

            $email = Str::lower($request->string('email')->toString());

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('portal-clock', function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        View::composer(['admin.dashboard', 'components.admin.sidebar', 'components.admin.inbox-tabs'], AdminShellComposer::class);
        View::composer('partials.header', SampleCartComposer::class);

        foreach ([
            Product::class,
            ProductImage::class,
            Category::class,
            Page::class,
            Post::class,
            PostAuthor::class,
            HomeImage::class,
            HomeSection::class,
            Project::class,
            Faq::class,
            JournalMedia::class,
        ] as $model) {
            $model::observe(SitemapObserver::class);
        }
    }

    private function trustConfiguredProxies(): void
    {
        $configured = config('app.trusted_proxies');
        if (! is_string($configured) || trim($configured) === '') {
            return;
        }

        TrustProxies::at(trim($configured) === '*'
            ? '*'
            : array_values(array_filter(array_map(trim(...), explode(',', $configured)))));

        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB);
    }
}
