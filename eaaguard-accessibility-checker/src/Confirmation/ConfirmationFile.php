<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Confirmation;

/** The file with which EAAGuard checks that the website belongs to the account. It exists only until that is done. */
final class ConfirmationFile
{
    public const PATH = '/.well-known/eaaguard-site-verification.txt';
    private const OPTION = 'eaaguard_confirmation';

    /** @param \Closure(): void $end ends the request */
    public function __construct(
        private readonly \Closure $end,
    ) {
    }

    /** Only what looks like a token is ever shown to visitors. */
    public function publish(string $content): bool
    {
        return preg_match('/^[a-z0-9]{32,128}$/iD', $content) === 1 && (update_option(self::OPTION, $content, false) || get_option(self::OPTION) === $content);
    }

    public function remove(): void
    {
        delete_option(self::OPTION);
    }

    /** Looks at the address first: a page for visitors costs no query. */
    public function answer(): void
    {
        $address = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        if (wp_parse_url($address, PHP_URL_PATH) !== self::PATH) {
            return;
        }
        $content = get_option(self::OPTION);
        if (!is_string($content)) {
            return;
        }
        status_header(200);
        nocache_headers();
        headers_sent() || header('Content-Type: text/plain; charset=utf-8');
        echo esc_html($content);
        ($this->end)();
    }
}
