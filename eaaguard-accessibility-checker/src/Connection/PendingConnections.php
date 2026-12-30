<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Connection;

/** One started connection per person, for a quarter of an hour, and good for one return. */
final class PendingConnections
{
    private const PREFIX = 'eaaguard_connecting_';

    public function keep(int $user, PendingConnection $pending): void
    {
        set_transient(self::PREFIX . $user, ['program' => $pending->program, 'state' => $pending->state, 'verifier' => $pending->verifier], 15 * MINUTE_IN_SECONDS);
    }

    public function take(int $user, string $state): ?PendingConnection
    {
        $saved = get_transient(self::PREFIX . $user);
        delete_transient(self::PREFIX . $user);
        if (!is_array($saved) || !hash_equals($saved['state'], $state)) {
            return null;
        }
        return new PendingConnection($saved['program'], $saved['state'], $saved['verifier']);
    }
}
