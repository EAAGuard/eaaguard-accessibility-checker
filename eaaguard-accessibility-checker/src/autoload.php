<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/** The plugin has no libraries, so its own classes are all there is to load. */
spl_autoload_register(static function (string $class): void {
    $prefix = 'EAAGuard\\AccessibilityChecker\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
