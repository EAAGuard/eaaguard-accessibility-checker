<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Connection;

/** The connection in the options of the website. Not loaded with every page, visitors never need it. */
final class ConnectionStore
{
    private const OPTION = 'eaaguard_connection';

    public function read(): ?Connection
    {
        $saved = get_option(self::OPTION);
        if (!is_array($saved) || !is_string($saved['key'] ?? null) || !is_string($saved['address'] ?? null)) {
            return null;
        }
        return new Connection($saved['key'], $saved['address']);
    }

    public function save(Connection $connection): void
    {
        update_option(self::OPTION, ['key' => $connection->key, 'address' => $connection->address], false);
    }

    public function delete(): void
    {
        delete_option(self::OPTION);
    }
}
