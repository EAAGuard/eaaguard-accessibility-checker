<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Api;

/** Where EAAGuard is: the addresses the plugin asks, and the pages it links to in the language of the reader. */
final class Addresses
{
    private const LANGUAGES = ['de', 'fr', 'es', 'it', 'nl'];

    /** @param string $origin without a slash at the end */
    public function __construct(
        private readonly string $origin,
    ) {
    }

    public function api(string $path): string
    {
        return "{$this->origin}/api/v1{$path}";
    }

    public function websiteAccess(): string
    {
        return $this->api('/website-access');
    }

    /** @param string $path the English form, for example "/compare/" */
    public function page(string $path): string
    {
        $language = substr(determine_locale(), 0, 2);
        return $this->origin . (in_array($language, self::LANGUAGES, true) ? "/{$language}" : '') . $path;
    }

    public function website(string $uuid): string
    {
        return $this->page('/app/site/') . '?id=' . rawurlencode($uuid);
    }

    public function statements(string $uuid): string
    {
        return $this->page('/app/statements/') . '?site=' . rawurlencode($uuid);
    }

    public function plans(): string
    {
        return $this->page('/app/billing/plans/');
    }
}
