<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Results;

use EAAGuard\AccessibilityChecker\Api\ApiFailure;

/** What EAAGuard has said, and when. */
final class Answer
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public readonly array $data,
        public readonly int $receivedAt,
        /** Why there is nothing newer, although it was asked for. */
        public readonly ?ApiFailure $failure = null,
    ) {
    }
}
