<?php

/**
 * Public Web & Storefront Routes
 *
 * Defines public catalog, live search, course checkout,
 * custom CMS pages, and payment gateway callbacks for Maarifazone.
 *
 * @author Renatus Bernardo
 */

use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Front\AboutController;
use App\Http\Controllers\Front\BundleController;
use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\CourseEnrollmentController;
use App\Http\Controllers\Front\CoursesController;
use App\Http\Controllers\Front\CurrencyController;
use App\Http\Controllers\Front\FaqController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\InstructorController;
use App\Http\Controllers\Front\NewsletterController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\ReviewController;
use App\Http\Controllers\Front\TestimonialController;
use App\Models\CustomPage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/currency/{code}', CurrencyController::class)->name('currency.switch');
Route::get('/language/{locale}', function (string $locale) {
    $code = strtolower(trim($locale));
    $supported = \App\Http\Middleware\SetLocale::getSupportedLocales();
    if (array_key_exists($code, $supported)) {
        session()->put('locale', $code);
        \Illuminate\Support\Facades\Cookie::queue(\App\Http\Middleware\SetLocale::COOKIE_NAME, $code, 60 * 24 * 365);
    }

    $previous = url()->previous();
    if ($previous) {
        // Strip stale ?lang= param from previous URL so switching stays clean
        $parts = parse_url($previous);
        $cleanUrl = ($parts['scheme'] ?? '') !== ''
            ? $parts['scheme'] . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '') . ($parts['path'] ?? '/')
            : ($parts['path'] ?? '/');
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $qs);
            unset($qs['lang']);
            if ($qs !== []) {
                $cleanUrl .= '?' . http_build_query($qs);
            }
        }

        return redirect()->to($cleanUrl);
    }

    return redirect()->route('home');
})->whereIn('locale', ['en', 'sw'])->name('locale.switch');

// Terms and conditions routes
Route::redirect('/terms-conditions', '/pages/terms-and-conditions', 301);

// About and contact routes
Route::get('/about', AboutController::class)->name('about');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

// Instructors routes
Route::get('/instructors', [InstructorController::class, 'index'])->name('instructors.index');
Route::get('/instructors/{instructor}', [InstructorController::class, 'show'])
    ->whereNumber('instructor')
    ->name('instructors.show');

// Testimonials and newsletter routes
Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
Route::get('/pages/{customPage:slug}', PageController::class)->name('pages.show');
Route::post('/newsletter/subscribe', [NewsletterController::class, 'store'])->name('newsletter.subscribe');

// Custom pages routes
try {
    $customPageSlugs = CustomPage::query()->pluck('slug')->filter()->all();

    if (!empty($customPageSlugs)) {
        Route::get('/{customPage:slug}', PageController::class)
            ->whereIn('customPage', $customPageSlugs)
            ->name('pages.legacy');
    }
} catch (\Throwable $exception) {
}

// FAQ routes
Route::get('/faq', FaqController::class)->name('faq');

// Courses & Live Search routes
Route::get('/live-search', [CoursesController::class, 'liveSearch'])->name('live-search');
Route::get('/courses', [CoursesController::class, 'index'])->name('courses');
Route::get('/courses-catalog', [CoursesController::class, 'index'])->name('courses.index');
Route::get('/courses/{course}', [CoursesController::class, 'show'])->name('courses.show');

// Bundle public routes
Route::get('/bundles', [BundleController::class, 'index'])->name('bundles.index');
Route::get('/bundles/{id}', [BundleController::class, 'show'])->name('bundles.show');

// Payment callbacks
Route::get('/payment/stripe/callback', [CourseEnrollmentController::class, 'stripeCallback'])->name('payment.stripe.callback');
Route::get('/payment/flutterwave/callback', [CourseEnrollmentController::class, 'flutterwaveCallback'])->name('payment.flutterwave.callback');
Route::get('/payment/paypal/callback', [CourseEnrollmentController::class, 'paypalCallback'])->name('payment.paypal.callback');
Route::match(['get', 'post'], '/payment/pesapal/callback', [CourseEnrollmentController::class, 'pesapalCallback'])->name('payment.pesapal.callback');
Route::match(['get', 'post'], '/payment/pesapal/ipn', [CourseEnrollmentController::class, 'pesapalIpn'])->name('payment.pesapal.ipn');
Route::get('/payment/pesapal/status', [CourseEnrollmentController::class, 'pesapalStatus'])->name('payment.pesapal.status');

// Course checkout routes
Route::middleware(['auth'])->group(function () {
    Route::get('/courses/{id}/checkout', [CourseEnrollmentController::class, 'checkout'])->name('courses.checkout');
    Route::post('/courses/{id}/checkout', [CourseEnrollmentController::class, 'processCheckout'])->name('courses.checkout.process');
    Route::get('/bundles/{id}/checkout', [CourseEnrollmentController::class, 'checkoutBundle'])->name('bundles.checkout');
    Route::post('/bundles/{id}/checkout', [CourseEnrollmentController::class, 'processCheckoutBundle'])->name('bundles.checkout.process');
    Route::get('/enrollment/success/{id}', [CourseEnrollmentController::class, 'success'])->name('enrollment.success');
    Route::post('/coupons/validate', [CourseEnrollmentController::class, 'validateCoupon'])->name('coupons.validate');

    // Courses reviews routes
    Route::post('/courses/{courseId}/reviews', [ReviewController::class, 'store'])->name('courses.reviews.store');
    Route::put('/courses/{courseId}/reviews/{reviewId}', [ReviewController::class, 'update'])->name('courses.reviews.update');

    // Admin impersonation routes
    Route::post('/admin/stop-impersonating', [ImpersonationController::class, 'stopImpersonating'])->name('admin.stop-impersonating');

    // Sovereign Media Vault — Chunked Upload API (Admin & Authorized Instructors)
    Route::prefix('admin/media')->name('media.upload.')->group(function () {
        Route::get('/session-keepalive', [\App\Http\Controllers\Admin\MediaUploadController::class, 'keepalive'])->name('keepalive');
        Route::post('/upload/init', [\App\Http\Controllers\Admin\MediaUploadController::class, 'init'])->name('init');
        Route::post('/upload/chunk', [\App\Http\Controllers\Admin\MediaUploadController::class, 'chunk'])->name('chunk');
        Route::post('/upload/complete', [\App\Http\Controllers\Admin\MediaUploadController::class, 'complete'])->name('complete');
        Route::get('/{uuid}/status', [\App\Http\Controllers\Admin\MediaUploadController::class, 'status'])->name('status');
        Route::delete('/{uuid}', [\App\Http\Controllers\Admin\MediaUploadController::class, 'destroy'])->name('destroy');
    });
});

// Sovereign Media Vault — Enrollment-Protected HLS, AES-128 Key, Stream, Player API & Private Document Endpoints
Route::prefix('media/{uuid}')->name('media.')->group(function () {
    Route::get('/player-config', [\App\Http\Controllers\Student\MediaStreamController::class, 'playerConfig'])->name('player.config');
    Route::get('/playlist.m3u8', [\App\Http\Controllers\Student\MediaStreamController::class, 'playlist'])->name('hls.playlist');
    Route::get('/variant/{quality}/index.m3u8', [\App\Http\Controllers\Student\MediaStreamController::class, 'variant'])->name('hls.variant');
    Route::get('/segment/{quality}/{segment}', [\App\Http\Controllers\Student\MediaStreamController::class, 'segment'])->name('hls.segment');
    Route::get('/key', [\App\Http\Controllers\Student\MediaStreamController::class, 'key'])->name('hls.key');
    Route::get('/stream', [\App\Http\Controllers\Student\MediaStreamController::class, 'stream'])->name('stream');
    Route::get('/document', [\App\Http\Controllers\Student\MediaStreamController::class, 'document'])->name('document');
});

// Native Embeddable Preview Player (YouTube-style iframe embed powered by R2/HLS backend)
Route::get('/embed/media/{uuid}', [\App\Http\Controllers\Student\MediaStreamController::class, 'embed'])->name('media.embed');

// Cron runner route
Route::get('/cron/run', [App\Http\Controllers\CronController::class, 'run'])->name('cron.run');

// Include portal route files
require __DIR__ . '/auth.php';
require __DIR__ . '/student.php';
require __DIR__ . '/instructor.php';
require __DIR__ . '/admin.php';
