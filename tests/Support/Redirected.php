<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests\Support;

/** Thrown in the place where the browser would be sent on. */
final class Redirected extends \RuntimeException
{
    public function __construct(
        public readonly string $url,
    ) {
        parent::__construct($url);
    }
}
