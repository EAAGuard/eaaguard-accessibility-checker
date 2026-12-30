<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Api;

final class ApiException extends \RuntimeException
{
    public function __construct(
        public readonly ApiFailure $failure,
    ) {
        parent::__construct($failure->value);
    }
}
