<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Confirmation;

use EAAGuard\AccessibilityChecker\Api\ApiException;
use EAAGuard\AccessibilityChecker\Api\ApiFailure;
use EAAGuard\AccessibilityChecker\Api\WebsiteAccess;

/** Shows EAAGuard that the website belongs to the account: puts the file in place and asks for the check. */
final class Confirmation
{
    public function __construct(
        private readonly WebsiteAccess $access,
        private readonly ConfirmationFile $file,
    ) {
    }

    /** @throws ApiException */
    public function run(string $key): void
    {
        $answer = $this->access->confirmation($key);
        if (($answer['is_confirmed'] ?? null) !== true) {
            if (($answer['path'] ?? null) !== ConfirmationFile::PATH || !is_string($answer['content'] ?? null) || !$this->file->publish($answer['content'])) {
                throw ApiFailure::BadAnswer->exception();
            }
            $this->access->confirm($key);
        }
        $this->file->remove();
    }
}
