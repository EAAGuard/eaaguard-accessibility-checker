<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Results;

use EAAGuard\AccessibilityChecker\Api\ApiException;
use EAAGuard\AccessibilityChecker\Api\ApiFailure;

/** Keeps the answers of EAAGuard for a while, and longer for the case that it cannot be reached. */
final class Answers
{
    private const OPTION = 'eaaguard_answers';
    private const FAILED = 'eaaguard_failed';
    /** After a failure nobody waits for the next attempt at every screen. */
    private const PAUSE_SECONDS = 60;
    private const MAX_ANSWERS = 30;

    /**
     * @param callable(): array<string, mixed> $ask
     * @param callable(array<string, mixed>): int $seconds how long an answer counts as new
     * @throws ApiException when there is not even an old answer, or the failure is about the connection itself
     */
    public function get(string $name, callable $ask, callable $seconds): Answer
    {
        $kept = $this->all()[$name] ?? null;
        if ($kept !== null && $kept['at'] + $seconds($kept['data']) > time()) {
            return new Answer($kept['data'], $kept['at']);
        }
        $paused = ApiFailure::tryFrom((string) get_transient(self::FAILED));
        try {
            $data = $paused === null ? $ask() : throw $paused->exception();
        } catch (ApiException $e) {
            if (!$e->failure->isPassing()) {
                throw $e;
            }
            if ($paused === null) {
                set_transient(self::FAILED, $e->failure->value, self::PAUSE_SECONDS);
            }
            return $kept === null ? throw $e : new Answer($kept['data'], $kept['at'], $e->failure);
        }
        $this->keep($name, $data);
        return new Answer($data, time());
    }

    /** The next look asks again. */
    public function forget(): void
    {
        delete_option(self::OPTION);
        delete_transient(self::FAILED);
    }

    /** @return array<string, array{at: int, data: array<string, mixed>}> */
    private function all(): array
    {
        $all = get_option(self::OPTION);
        return is_array($all) ? $all : [];
    }

    /** @param array<string, mixed> $data */
    private function keep(string $name, array $data): void
    {
        $all = $this->all();
        unset($all[$name]);
        $all[$name] = ['at' => time(), 'data' => $data];
        update_option(self::OPTION, array_slice($all, -self::MAX_ANSWERS, null, true), false);
    }
}
