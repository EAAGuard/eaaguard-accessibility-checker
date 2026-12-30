<?php
/** Deleting the plugin ends its access to EAAGuard and removes what it has stored, on every website of a network. */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

require_once __DIR__ . '/src/autoload.php';

(static function (): void {
    $plugin = new EAAGuard\AccessibilityChecker\Plugin(__DIR__ . '/eaaguard-accessibility-checker.php');
    if (!is_multisite()) {
        $plugin->remove();
        return;
    }
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site) {
        switch_to_blog($site);
        $plugin->remove();
        restore_current_blog();
    }
})();
