<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Connection\Website;

/** The one page of the plugin, its parts and the right that opens it. */
final class Screen
{
    public const SLUG = 'eaaguard';
    public const RIGHT = 'manage_options';
    public const HOOK = 'toplevel_page_' . self::SLUG;
    public const PROBLEM = 'problem';
    public const OFFSET = 'offset';

    /** @param array<string, string|int> $parameters */
    public static function url(array $parameters = []): string
    {
        return admin_url('admin.php?' . http_build_query(['page' => self::SLUG] + $parameters, '', '&', PHP_QUERY_RFC3986));
    }

    /** Where EAAGuard sends the browser back to. Behind a proxy WordPress may take its own admin area for unprotected; the address of the website knows better. */
    public static function returnAddress(Website $website): string
    {
        return $website->isSecure() ? set_url_scheme(self::url(), 'https') : self::url();
    }

    /** A parameter of the address. It only chooses what is shown, every change goes through Actions with a nonce. */
    public static function parameter(string $name): string
    {
        $value = $_GET[$name] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- read only; cleaned in the next line
        return is_string($value) ? sanitize_text_field(wp_unslash($value)) : '';
    }

    public static function offset(): int
    {
        return absint(self::parameter(self::OFFSET));
    }
}
