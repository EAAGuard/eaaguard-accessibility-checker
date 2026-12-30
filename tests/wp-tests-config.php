<?php

declare(strict_types=1);

// WordPress test suite configuration. The database comes from the environment, never from defaults:
// the suite drops and recreates every wptests_ table, so it must only ever point at a throwaway database.
foreach (['WP_TESTS_DB_NAME', 'WP_TESTS_DB_USER', 'WP_TESTS_DB_PASSWORD', 'WP_TESTS_DB_HOST'] as $name) {
    if (getenv($name) === false) {
        fwrite(STDERR, "$name must be set (see README.md)" . PHP_EOL);
        exit(1);
    }
}

define('ABSPATH', dirname(__DIR__) . '/vendor/roots/wordpress-no-content/');
define('WP_CONTENT_DIR', dirname(__DIR__) . '/.wp-content');
define('WP_DEFAULT_THEME', 'default');
define('WP_DEBUG', true);

define('DB_NAME', getenv('WP_TESTS_DB_NAME'));
define('DB_USER', getenv('WP_TESTS_DB_USER'));
define('DB_PASSWORD', getenv('WP_TESTS_DB_PASSWORD'));
define('DB_HOST', getenv('WP_TESTS_DB_HOST'));
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

$table_prefix = 'wptests_';

define('WP_TESTS_DOMAIN', 'shop.example');
define('WP_TESTS_EMAIL', 'admin@shop.example');
define('WP_TESTS_TITLE', 'EAAGuard tests');
define('WP_PHP_BINARY', 'php');
define('WPLANG', '');
