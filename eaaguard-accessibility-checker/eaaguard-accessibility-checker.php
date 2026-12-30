<?php
/**
 * Plugin Name:       EAAGuard Accessibility Checker
 * Plugin URI:        https://eaaguard.com/docs/wordpress/
 * Description:       Shows in your admin area which accessibility problems EAAGuard has found on your website, with links to the editor of each page. Needs an EAAGuard account with a paid plan.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            EAAGuard
 * Author URI:        https://eaaguard.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eaaguard-accessibility-checker
 * Domain Path:       /languages
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/src/autoload.php';

(new EAAGuard\AccessibilityChecker\Plugin(__FILE__))->start();
