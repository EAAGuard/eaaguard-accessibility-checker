# EAAGuard Accessibility Checker for WordPress

Shows in the admin area which accessibility problems [EAAGuard](https://eaaguard.com) has found on a website or WooCommerce shop, with a link from each place to the editor of the page. The plugin is free, but it needs an EAAGuard account with a paid plan. [eaaguard.com/docs/wordpress](https://eaaguard.com/docs/wordpress/) describes what it shows and what it sends.

## Layout

- `eaaguard-accessibility-checker/` is the plugin as it is distributed. It has no libraries and no build step for its code.
- `eaaguard-accessibility-checker/src/Plugin.php` is the only place where objects are made and hooks are set.
- `tests/` runs the plugin inside WordPress, with and without WooCommerce, and on a network. No test reaches EAAGuard.
- `bin/check` runs every check, `bin/versions 6.5` runs the tests with another version of WordPress, `bin/build` makes the zip, `bin/translations` makes the language files.
- `.wordpress-org/` has the pictures of the page on WordPress.org.

## Tests

The tests need PHP 8.1 or newer with mysqli and pcov, Composer, gettext and an empty MySQL database. They drop and recreate tables, so never point them at a database that is in use.

    composer install
    export WP_TESTS_DB_HOST=127.0.0.1:3306 WP_TESTS_DB_USER=root WP_TESTS_DB_PASSWORD=test WP_TESTS_DB_NAME=wordpress_test
    bin/check

## Another EAAGuard server

For development, `define('EAAGUARD_ORIGIN', 'http://localhost:18700');` in `wp-config.php` points the plugin to another server.

## License

GPL-2.0-or-later
