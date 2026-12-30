<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Results;

use EAAGuard\AccessibilityChecker\Api\WebsiteAccess;

/** The figures and problems of this website, from the kept answers where they are still new. */
final class Results
{
    private const QUIET_SECONDS = 15 * MINUTE_IN_SECONDS;
    private const SCANNING_SECONDS = 30;

    public function __construct(
        private readonly WebsiteAccess $access,
        private readonly Answers $answers,
    ) {
    }

    public function overview(string $key): Answer
    {
        return $this->answers->get(
            'overview',
            fn (): array => $this->access->overview($key),
            static fn (array $overview): int => self::isScanning($overview) ? self::SCANNING_SECONDS : self::QUIET_SECONDS,
        );
    }

    /** @param string $scan the latest one: the list of another scan is another answer */
    public function problems(string $key, string $scan, int $offset): Answer
    {
        return $this->answers->get("problems {$scan} {$offset}", fn (): array => $this->access->problems($key, $offset), static fn (): int => self::QUIET_SECONDS);
    }

    public function problem(string $key, string $scan, string $id, int $offset): Answer
    {
        return $this->answers->get("problem {$scan} {$id} {$offset}", fn (): array => $this->access->problem($key, $id, $offset), static fn (): int => self::QUIET_SECONDS);
    }

    /** @param array<string, mixed> $overview */
    public static function isScanning(array $overview): bool
    {
        return in_array($overview['website']['scan_job']['status'] ?? null, ['pending', 'running'], true);
    }
}
