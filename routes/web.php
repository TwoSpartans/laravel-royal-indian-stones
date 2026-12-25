<?php

use App\Http\Controllers\Admin\BlogStudioController;
use App\Http\Controllers\Admin\BulkEnquiryController as AdminBulkEnquiryController;
use App\Http\Controllers\Admin\CatalogueController as AdminCatalogueController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EnquiryController as AdminEnquiryController;
use App\Http\Controllers\Admin\HomePageController;
use App\Http\Controllers\Admin\JournalSettingController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\OutreachController;
use App\Http\Controllers\Admin\OutreachMentionController;
use App\Http\Controllers\Admin\OutreachProfileController;
use App\Http\Controllers\Admin\OutreachTopicController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SampleGradeController;
use App\Http\Controllers\Admin\SampleOrderController as AdminSampleOrderController;
use App\Http\Controllers\Admin\SampleProductConfigController;
use App\Http\Controllers\Admin\SampleSettingController;
use App\Http\Controllers\Admin\SampleSizeController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SitemapController as AdminSitemapController;
use App\Http\Controllers\BulkEnquiryController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ECatalogueController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\SampleCartController;
use App\Http\Controllers\SampleCheckoutController;
use App\Http\Controllers\SampleOrderTrackingController;
use App\Http\Controllers\SamplePageController;
use App\Http\Controllers\SampleProductController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\NoindexAdminResponses;
use Illuminate\Support\Facades\Route;

Route::middleware([NoindexAdminResponses::class, 'guest'])->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:admin-login')->name('admin.login.store');
});

Route::middleware([NoindexAdminResponses::class, 'auth', 'site.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', SearchController::class)->name('search');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/enquiries', [AdminEnquiryController::class, 'index'])->name('enquiries');
    Route::post('/enquiries/bulk', [AdminEnquiryController::class, 'bulk'])->name('enquiries.bulk');
    Route::get('/enquiries/{enquiry}', [AdminEnquiryController::class, 'show'])->name('enquiries.show');
    Route::put('/enquiries/{enquiry}', [AdminEnquiryController::class, 'update'])->name('enquiries.update');
    Route::delete('/enquiries/{enquiry}', [AdminEnquiryController::class, 'destroy'])->name('enquiries.destroy');
    Route::get('/sample-settings', [SampleSettingController::class, 'edit'])->name('sample-settings.edit');
    Route::put('/sample-settings', [SampleSettingController::class, 'update'])->name('sample-settings.update');
    Route::get('/sample-products', [SampleProductConfigController::class, 'index'])->name('sample-products.index');
    Route::get('/sample-products/{product}', [SampleProductConfigController::class, 'edit'])->name('sample-products.edit');
    Route::put('/sample-products/{product}', [SampleProductConfigController::class, 'update'])->name('sample-products.update');
    Route::put('/sample-categories/{category}', [SampleProductConfigController::class, 'updateCategory'])->name('sample-categories.update');
    Route::get('/sample-grades', [SampleGradeController::class, 'index'])->name('sample-grades.index');
    Route::put('/sample-grades/categories/{category}', [SampleGradeController::class, 'updateCategory'])->name('sample-grades.categories.update');
    Route::put('/sample-grades/products/{product}', [SampleGradeController::class, 'updateProduct'])->name('sample-grades.products.update');
    Route::get('/sample-sizes', [SampleSizeController::class, 'index'])->name('sample-sizes.index');
    Route::post('/sample-sizes', [SampleSizeController::class, 'store'])->name('sample-sizes.store');
    Route::put('/sample-sizes/{sampleSize}', [SampleSizeController::class, 'update'])->name('sample-sizes.update');
    Route::get('/sample-orders', [AdminSampleOrderController::class, 'index'])->name('sample-orders.index');
    Route::post('/sample-orders/bulk', [AdminSampleOrderController::class, 'bulk'])->name('sample-orders.bulk');
    Route::get('/sample-orders/{sampleOrder}', [AdminSampleOrderController::class, 'show'])->name('sample-orders.show');
    Route::put('/sample-orders/{sampleOrder}', [AdminSampleOrderController::class, 'update'])->name('sample-orders.update');
    Route::get('/inquiries', [AdminBulkEnquiryController::class, 'index'])->name('inquiries.index');
    Route::post('/inquiries/bulk', [AdminBulkEnquiryController::class, 'bulk'])->name('inquiries.bulk');
    Route::get('/inquiries/{enquiry}', [AdminBulkEnquiryController::class, 'show'])->name('inquiries.show');
    Route::put('/inquiries/{enquiry}', [AdminBulkEnquiryController::class, 'update'])->name('inquiries.update');
    Route::delete('/inquiries/{enquiry}', [AdminBulkEnquiryController::class, 'destroy'])->name('inquiries.destroy');
    Route::post('/inquiries/{enquiry}/notes', [AdminBulkEnquiryController::class, 'storeNote'])->name('inquiries.notes.store');
    Route::post('/inquiries/{enquiry}/replies', [AdminBulkEnquiryController::class, 'storeReply'])->name('inquiries.replies.store');
    Route::get('/inquiries/{enquiry}/attachments/{attachment}', [AdminBulkEnquiryController::class, 'download'])->name('inquiries.attachments.download');
    Route::get('/newsletter', [AdminNewsletterController::class, 'index'])->name('newsletter');
    Route::delete('/newsletter/{subscriber}', [AdminNewsletterController::class, 'destroy'])->name('newsletter.destroy');
    Route::get('/posts', [AdminPostController::class, 'index'])->name('posts.index');
    Route::get('/posts/studio/create', [BlogStudioController::class, 'create'])->name('posts.studio.create');
    Route::get('/posts/studio/products', [BlogStudioController::class, 'products'])->name('posts.studio.products');
    Route::get('/posts/studio/product-cards', [BlogStudioController::class, 'productCards'])->name('posts.studio.product-cards');
    Route::get('/posts/create', [AdminPostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [AdminPostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{post}/studio', [BlogStudioController::class, 'show'])->name('posts.studio');
    Route::put('/posts/{post}/studio', [BlogStudioController::class, 'save'])->name('posts.studio.save');
    Route::post('/posts/{post}/studio/preview', [BlogStudioController::class, 'preview'])->name('posts.studio.preview');
    Route::post('/posts/{post}/studio/publish', [BlogStudioController::class, 'publish'])->name('posts.studio.publish');
    Route::post('/posts/{post}/studio/schedule', [BlogStudioController::class, 'schedule'])->name('posts.studio.schedule');
    Route::delete('/posts/{post}/studio/schedule', [BlogStudioController::class, 'cancelSchedule'])->name('posts.studio.schedule.cancel');
    Route::post('/posts/{post}/studio/convert', [BlogStudioController::class, 'convert'])->name('posts.studio.convert');
    Route::post('/posts/{post}/studio/media', [BlogStudioController::class, 'media'])->name('posts.studio.media');
    Route::get('/posts/{post}/preview', [BlogStudioController::class, 'previewPage'])->name('posts.preview');
    Route::get('/posts/{post}/edit', [AdminPostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [AdminPostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [AdminPostController::class, 'destroy'])->name('posts.destroy');
    Route::get('/post-categories', [PostCategoryController::class, 'index'])->name('post-categories.index');
    Route::post('/post-categories', [PostCategoryController::class, 'store'])->name('post-categories.store');
    Route::put('/post-categories/{postCategory}', [PostCategoryController::class, 'update'])->name('post-categories.update');
    Route::delete('/post-categories/{postCategory}', [PostCategoryController::class, 'destroy'])->name('post-categories.destroy');
    Route::get('/comments', [AdminCommentController::class, 'index'])->name('comments.index');
    Route::post('/comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
    Route::delete('/comments/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');
    Route::get('/journal', [JournalSettingController::class, 'edit'])->name('journal.edit');
    Route::put('/journal', [JournalSettingController::class, 'update'])->name('journal.update');
    Route::get('/home', [HomePageController::class, 'edit'])->name('home.edit');
    Route::put('/home/{section}', [HomePageController::class, 'update'])->where('section', 'hero|supplier|explore|stones|journal|enquiry')->name('home.update');
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories/reorder', [AdminCategoryController::class, 'reorder'])->name('categories.reorder');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
    Route::match(['put', 'patch'], '/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/catalogues', [AdminCatalogueController::class, 'index'])->name('catalogues.index');
    Route::get('/catalogues/create', [AdminCatalogueController::class, 'create'])->name('catalogues.create');
    Route::post('/catalogues/reorder', [AdminCatalogueController::class, 'reorder'])->name('catalogues.reorder');
    Route::post('/catalogues', [AdminCatalogueController::class, 'store'])->name('catalogues.store');
    Route::get('/catalogues/{catalogue}/edit', [AdminCatalogueController::class, 'edit'])->name('catalogues.edit');
    Route::match(['put', 'patch'], '/catalogues/{catalogue}', [AdminCatalogueController::class, 'update'])->name('catalogues.update');
    Route::delete('/catalogues/{catalogue}', [AdminCatalogueController::class, 'destroy'])->name('catalogues.destroy');
    Route::get('/catalogue-pdf', fn () => redirect()->route('admin.catalogues.index'));
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::post('/products/bulk', [AdminProductController::class, 'bulk'])->name('products.bulk');
    Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::post('/products/{product}/duplicate', [AdminProductController::class, 'duplicate'])->name('products.duplicate');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::get('/outreach', [OutreachController::class, 'index'])->name('outreach.index');
    Route::post('/outreach/warnings/ignore', [OutreachController::class, 'ignore'])->name('outreach.warnings.ignore');
    Route::delete('/outreach/warnings/ignore', [OutreachController::class, 'restore'])->name('outreach.warnings.restore');
    Route::get('/outreach/mentions', [OutreachMentionController::class, 'index'])->name('outreach.mentions.index');
    Route::post('/outreach/mentions', [OutreachMentionController::class, 'store'])->name('outreach.mentions.store');
    Route::put('/outreach/mentions/{mention}', [OutreachMentionController::class, 'update'])->name('outreach.mentions.update');
    Route::delete('/outreach/mentions/{mention}', [OutreachMentionController::class, 'destroy'])->name('outreach.mentions.destroy');
    Route::get('/outreach/profiles', [OutreachProfileController::class, 'index'])->name('outreach.profiles.index');
    Route::post('/outreach/profiles', [OutreachProfileController::class, 'store'])->name('outreach.profiles.store');
    Route::put('/outreach/profiles/{profile}', [OutreachProfileController::class, 'update'])->name('outreach.profiles.update');
    Route::delete('/outreach/profiles/{profile}', [OutreachProfileController::class, 'destroy'])->name('outreach.profiles.destroy');
    Route::get('/outreach/topics', [OutreachTopicController::class, 'index'])->name('outreach.topics.index');
    Route::post('/outreach/topics', [OutreachTopicController::class, 'store'])->name('outreach.topics.store');
    Route::put('/outreach/topics/{topic}', [OutreachTopicController::class, 'update'])->name('outreach.topics.update');
    Route::delete('/outreach/topics/{topic}', [OutreachTopicController::class, 'destroy'])->name('outreach.topics.destroy');
    Route::get('/sitemap', [AdminSitemapController::class, 'index'])->name('sitemap.index');
    Route::get('/sitemap/exclusions', [AdminSitemapController::class, 'exclusions'])->name('sitemap.exclusions');
    Route::get('/sitemap/history', [AdminSitemapController::class, 'history'])->name('sitemap.history');
    Route::post('/sitemap/regenerate', [AdminSitemapController::class, 'regenerate'])->name('sitemap.regenerate');
    Route::post('/sitemap/regenerate-group', [AdminSitemapController::class, 'regenerateGroup'])->name('sitemap.regenerate-group');
    Route::post('/sitemap/validate', [AdminSitemapController::class, 'validateSitemap'])->name('sitemap.validate');
});

Route::get('/', HomeController::class)->name('home');
Route::get('/products', CatalogueController::class)->name('catalogue');
Route::get('/catalogue/products.json', [CatalogueController::class, 'data'])->middleware('cache.headers:public;max_age=60;etag')->name('catalogue.data');
Route::get('/e-catalogue', [ECatalogueController::class, '__invoke'])->name('e-catalogue');
Route::get('/e-catalogue/preview/{catalogue:slug}', [ECatalogueController::class, 'preview'])->name('e-catalogue.preview');
Route::get('/contact', ContactController::class)->name('contact');
Route::post('/contact', EnquiryController::class)->name('enquiry.store');
Route::post('/newsletter', NewsletterController::class)->name('newsletter.store');
Route::get('/samples/products/{slug}', [SampleProductController::class, 'show'])->name('samples.products.show');
Route::get('/samples', [SamplePageController::class, 'index'])->name('samples.index');
Route::redirect('/samples/cart', '/samples');
Route::redirect('/samples/checkout', '/samples/details');
Route::get('/samples/cart/summary', [SampleCartController::class, 'summary'])->name('samples.cart.summary');
Route::post('/samples/cart', [SampleCartController::class, 'store'])->middleware('throttle:samples-cart')->name('samples.cart.store');
Route::post('/samples/cart/preview', [SampleCartController::class, 'preview'])->middleware('throttle:samples-preview')->name('samples.cart.preview');
Route::patch('/samples/cart/{item}', [SampleCartController::class, 'update'])->middleware('throttle:samples-cart')->name('samples.cart.update');
Route::delete('/samples/cart/{item}', [SampleCartController::class, 'destroy'])->middleware('throttle:samples-cart')->name('samples.cart.destroy');
Route::get('/samples/details', [SampleCheckoutController::class, 'details'])->name('samples.details');
Route::post('/samples/details', [SampleCheckoutController::class, 'saveDetails'])->middleware('throttle:samples-checkout')->name('samples.details.save');
Route::get('/samples/review', [SampleCheckoutController::class, 'review'])->name('samples.review');
Route::post('/samples/review', [SampleCheckoutController::class, 'place'])->middleware('throttle:samples-checkout')->name('samples.place');
Route::get('/samples/orders/{sampleOrder}/pay', [SampleCheckoutController::class, 'pay'])->name('samples.pay');
Route::post('/samples/orders/{sampleOrder}/pay', [SampleCheckoutController::class, 'confirm'])->middleware('throttle:samples-checkout')->name('samples.pay.confirm');
Route::get('/samples/orders/{sampleOrder}/confirmation', [SampleCheckoutController::class, 'confirmation'])->name('samples.confirmation');
Route::get('/samples/track', [SampleOrderTrackingController::class, 'create'])->name('samples.track');
Route::post('/samples/track', [SampleOrderTrackingController::class, 'show'])->middleware('throttle:samples-track')->name('samples.track.show');
Route::post('/inquiries', [BulkEnquiryController::class, 'store'])->name('inquiries.store');
Route::post('/payments/razorpay/webhook', RazorpayWebhookController::class)->name('payments.razorpay.webhook');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.xml');
Route::get('/sitemap-{name}.xml', [SitemapController::class, 'show'])
    ->where('name', '[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*')
    ->name('sitemap.show');
Route::get('/blogs', function () {
    $query = request()->getQueryString();

    return redirect('/blog'.($query ? '?'.$query : ''), 301);
});
Route::post('/{slug}/comments', [CommentController::class, 'store'])->middleware('throttle:comments')->where('slug', '[A-Za-z0-9_-]+')->name('comments.store');

Route::redirect('/index.html', '/', 301);
Route::redirect('/index', '/', 301);
Route::redirect('/about', '/aboutus', 301);
Route::redirect(
    '/blog-the-tranquil-beauty-and-creative-applications of-natural-pebbles-240204',
    '/blog-the-tranquil-beauty-and-creative-applications-of-natural-pebbles-240204',
    301,
);
Route::get('/{slug}.html', function (string $slug) {
    return redirect('/'.$slug, 301);
})->where('slug', '[A-Za-z0-9_-]+');

require __DIR__.'/portal.php';

Route::get('/{slug}', [SiteController::class, 'show'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->name('site.show');
