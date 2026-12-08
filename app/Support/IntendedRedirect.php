<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Role-aware, same-origin intended redirect manager.
 *
 * Ensures learners resume checkout directly after login/registration and
 * admins/instructors return to the exact Course Builder page after a session timeout.
 */
class IntendedRedirect
{
    /**
     * Paths that should never be stored or used as post-login destinations.
     */
    private const BLOCKED_PREFIXES = [
        '/login',
        '/register',
        '/logout',
        '/forgot-password',
        '/reset-password',
        '/email/verify',
        '/password/force-change',
        '/api/',
        '/admin/media/',
        '/media/',
    ];

    /**
     * Validate and normalize an intended URL to a safe same-origin relative path + query.
     */
    public static function sanitize(?string $url, Request $request): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        // Disallow protocol-relative URLs (//evil.com) or control characters
        if (str_starts_with($url, '//') || preg_match('/[\r\n]/', $url)) {
            return null;
        }

        $parsed = parse_url($url);
        if ($parsed === false) {
            return null;
        }

        // If an absolute URL was provided, ensure it belongs to the same site (allowing www <-> apex match)
        if (! empty($parsed['host'])) {
            $requestHost = strtolower(preg_replace('/^www\./i', '', $request->getHost()));
            $appHost = strtolower(preg_replace('/^www\./i', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)));
            $targetHost = strtolower(preg_replace('/^www\./i', '', (string) $parsed['host']));

            if ($targetHost !== $requestHost && ($appHost === '' || $targetHost !== $appHost)) {
                return null;
            }
        }

        $path = '/' . ltrim((string) ($parsed['path'] ?? '/'), '/');

        // Strip any subdirectory base path when checking prefixes (supports local WAMP /maarifazone/*)
        $basePath = rtrim($request->getBaseUrl(), '/');
        $logicalPath = $basePath !== '' && str_starts_with($path, $basePath . '/')
            ? substr($path, strlen($basePath))
            : $path;

        if ($logicalPath === '' || $logicalPath === '/') {
            return null;
        }

        foreach (self::BLOCKED_PREFIXES as $prefix) {
            if ($logicalPath === rtrim($prefix, '/') || str_starts_with($logicalPath, $prefix)) {
                return null;
            }
        }

        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
        $fragment = isset($parsed['fragment']) && $parsed['fragment'] !== '' ? '#' . $parsed['fragment'] : '';

        return $path . $query . $fragment;
    }

    /**
     * Persist an explicit redirect/intended URL into the session if valid.
     */
    public static function remember(Request $request, ?string $explicitUrl = null): ?string
    {
        $candidate = $explicitUrl
            ?? $request->input('redirect')
            ?? $request->input('intended');

        $safe = self::sanitize(is_string($candidate) ? $candidate : null, $request);
        if ($safe !== null) {
            $request->session()->put('url.intended', $safe);
        }

        return $safe;
    }

    /**
     * Resolve the post-authentication redirect response, honoring intended URL when role-compatible.
     */
    public static function resolve(Request $request, User $user): RedirectResponse
    {
        $explicit = self::sanitize(
            is_string($request->input('redirect')) ? $request->input('redirect') : (is_string($request->input('intended')) ? $request->input('intended') : null),
            $request
        );

        $rawIntended = $request->session()->pull('url.intended');
        $sessionIntended = self::sanitize(is_string($rawIntended) ? $rawIntended : null, $request);

        $target = $explicit ?? $sessionIntended;

        if ($target !== null && self::isAllowedForUser($target, $request, $user)) {
            return redirect()->to($target);
        }

        return redirect()->to(self::defaultDashboardFor($user));
    }

    /**
     * Determine whether the authenticated user's role is allowed to land on the intended path.
     */
    public static function isAllowedForUser(string $path, Request $request, User $user): bool
    {
        $basePath = rtrim($request->getBaseUrl(), '/');
        $logicalPath = $basePath !== '' && str_starts_with($path, $basePath . '/')
            ? substr($path, strlen($basePath))
            : $path;

        if (str_starts_with($logicalPath, '/admin')) {
            return $user->isAdmin();
        }

        if (str_starts_with($logicalPath, '/instructor')) {
            return $user->isInstructor() || $user->isAdmin();
        }

        return true;
    }

    /**
     * Default post-login dashboard URL for a user.
     */
    public static function defaultDashboardFor(User $user): string
    {
        if ($user->isAdmin()) {
            return route('admin.dashboard');
        }

        if ($user->isInstructor()) {
            return route('instructor.dashboard');
        }

        return route('student.dashboard');
    }
}
