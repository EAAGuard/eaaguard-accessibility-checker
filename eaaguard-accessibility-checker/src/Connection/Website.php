<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Connection;

/** The address of this website, as WordPress keeps it. */
final class Website
{
    private const COMPUTER = ['localhost', '127.0.0.1', '[::1]'];

    private function __construct(
        public readonly string $address,
    ) {
    }

    /** Not home_url(): plugins for several languages put the language of the reader into it. */
    public static function here(): self
    {
        return new self(trailingslashit((string) get_option('home')));
    }

    /** "https" and "www." come and go on the same website; another host or folder is another website. */
    public function isAt(string $address): bool
    {
        return self::place($this->address) === self::place($address);
    }

    public function isOnAComputer(): bool
    {
        return in_array(wp_parse_url($this->address, PHP_URL_HOST), self::COMPUTER, true);
    }

    /** Without HTTPS the key would travel in the open. */
    public function canConnect(): bool
    {
        return $this->isSecure() || $this->isOnAComputer();
    }

    public function isSecure(): bool
    {
        return wp_parse_url($this->address, PHP_URL_SCHEME) === 'https';
    }

    private static function place(string $address): string
    {
        return strtolower((string) preg_replace('#^https?://(www\.)?#i', '', trailingslashit($address)));
    }
}
