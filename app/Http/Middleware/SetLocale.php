<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Set Locale Middleware
 *
 * Resolves the active UI language (English or Swahili) from query string, session,
 * browser cookie, user preference, or system default, sets App & Carbon locales,
 * and shares supported language packs with public/portal views.
 *
 * @package App\Http\Middleware
 * @author Renatus Bernardo
 */
class SetLocale
{
    public const COOKIE_NAME = 'mz_locale';

    /**
     * Get the dynamic list of supported locales from resources/lang directories (en & sw only).
     */
    public static function getSupportedLocales(): array
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('active_system_locales', function () {
            return app(\App\Services\LanguageManagerService::class)->getSupportedLocales();
        });
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedCurrencies = supported_switch_currencies();
        if ($request->filled('currency')) {
            $requestedCurrency = normalize_currency_code((string) $request->query('currency'));
            if (isset($supportedCurrencies[$requestedCurrency])) {
                session()->put('active_currency', $requestedCurrency);
            }
        }

        $activeCurrency = active_currency_code();
        View::share('activeCurrency', $activeCurrency);
        View::share('currencyCode', $activeCurrency);
        View::share('currencySymbol', currency_symbol($activeCurrency));
        View::share('exchangeRateUsdToTzs', usd_to_tzs_rate());

        // Skip locale switching for admin routes — admin area stays in the default locale
        if ($request->is('admin/*') || $request->routeIs('admin.*')) {
            return $next($request);
        }

        // Priority: query param > session > cookie > user preference > default
        $locale = $this->resolveLocale($request);

        // Persist explicit switch across session + 1-year cookie
        if ($request->filled('lang') && $this->isSupported((string) $request->query('lang'))) {
            session()->put('locale', $locale);
            Cookie::queue(self::COOKIE_NAME, $locale, 60 * 24 * 365);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        // Share locale info with all views for the language switcher
        View::share('currentLocale', $locale);
        View::share('availableLocales', self::getSupportedLocales());

        return $next($request);
    }

    /**
     * Resolve the locale from the request context.
     */
    protected function resolveLocale(Request $request): string
    {
        // 1. Explicit query parameter (?lang=sw or ?lang=en)
        if ($request->filled('lang') && $this->isSupported((string) $request->query('lang'))) {
            return strtolower((string) $request->query('lang'));
        }

        // 2. Session (persisted from a previous switch)
        if (session()->has('locale') && $this->isSupported((string) session('locale'))) {
            return strtolower((string) session('locale'));
        }

        // 3. Persistent browser cookie
        $cookieLocale = (string) $request->cookie(self::COOKIE_NAME, '');
        if ($cookieLocale !== '' && $this->isSupported($cookieLocale)) {
            session()->put('locale', strtolower($cookieLocale));

            return strtolower($cookieLocale);
        }

        // 4. Authenticated user preference (if the column exists)
        if ($request->user() && ! empty($request->user()->locale) && $this->isSupported((string) $request->user()->locale)) {
            return strtolower((string) $request->user()->locale);
        }

        // 5. Fall back to the app default
        return config('app.locale', 'en');
    }

    /**
     * Check whether the locale code is supported.
     */
    protected function isSupported(?string $locale): bool
    {
        if (! $locale) {
            return false;
        }

        return array_key_exists(strtolower($locale), self::getSupportedLocales());
    }
}
