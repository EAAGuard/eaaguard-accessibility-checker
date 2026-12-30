<?php

declare(strict_types=1);

// Loads WordPress with the plugin, and WooCommerce too when WITH_WOOCOMMERCE=1.
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

// wp-content lives outside the WordPress package: the plugins are linked in, so that their addresses are real.
foreach (['plugins', 'uploads', 'themes'] as $folder) {
    if (!is_dir("{$root}/.wp-content/{$folder}")) {
        mkdir("{$root}/.wp-content/{$folder}", 0777, true);
    }
}
$plugins = ['eaaguard-accessibility-checker' => $root . '/eaaguard-accessibility-checker'];
if (getenv('WITH_WOOCOMMERCE') === '1') {
    $plugins['woocommerce'] = $root . '/vendor/woocommerce/woocommerce';
}
foreach ($plugins as $name => $target) {
    if (!is_link("{$root}/.wp-content/plugins/{$name}")) {
        symlink($target, "{$root}/.wp-content/plugins/{$name}");
    }
}

// The plugin shows itself only in the admin area.
define('WP_ADMIN', true);

putenv('WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php');
$testsDir = $root . '/vendor/wp-phpunit/wp-phpunit';
require $testsDir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', static function () use ($root, $plugins): void {
    foreach (array_keys($plugins) as $name) {
        $file = "{$root}/.wp-content/plugins/{$name}/{$name}.php";
        wp_register_plugin_realpath($file);
        require $file;
    }
});
if (isset($plugins['woocommerce'])) {
    tests_add_filter('setup_theme', static function (): void {
        WC_Install::install();
        $GLOBALS['wp_roles'] = new WP_Roles();
    });
}

require $testsDir . '/includes/bootstrap.php';
