<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Connection;

final class Connection
{
    public function __construct(
        public readonly string $key,
        /** The website it was made for: a copy of the website has another one and leaves the key alone. */
        public readonly string $address,
    ) {
    }
}
