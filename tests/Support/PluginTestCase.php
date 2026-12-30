<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests\Support;

use EAAGuard\AccessibilityChecker\Admin\Action;
use EAAGuard\AccessibilityChecker\Admin\Screen;

abstract class PluginTestCase extends \WP_UnitTestCase
{
    protected const SITE = 'https://shop.example/';
    protected FakeEaaguard $eaaguard;

    public function set_up(): void
    {
        parent::set_up();
        update_option('home', 'https://shop.example');
        update_option('siteurl', 'https://shop.example');
        $this->eaaguard = new FakeEaaguard();
        $this->eaaguard->listen();
        add_filter('wp_redirect', static fn (string $url) => throw new Redirected($url));
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        [$_GET, $_POST, $_REQUEST] = [[], [], []];
        do_action('admin_menu');
    }

    protected function connect(string $address = self::SITE): void
    {
        update_option('eaaguard_connection', ['key' => FakeEaaguard::KEY, 'address' => $address]);
    }

    /** The page of the plugin as the browser gets it. @param array<string, string> $parameters */
    protected function page(array $parameters = []): string
    {
        $_GET = ['page' => Screen::SLUG] + $parameters;
        ob_start();
        try {
            do_action('load-' . Screen::HOOK);
            do_action(Screen::HOOK);
        } finally {
            $html = (string) ob_get_clean();
        }
        return $html;
    }

    /** Presses a button. @param array<string, string> $fields @return string where the browser goes then */
    protected function press(Action $action, array $fields = []): string
    {
        $_POST = $_REQUEST = $fields + ['_wpnonce' => wp_create_nonce($action->value)];
        return $this->target(static fn () => do_action("admin_post_{$action->value}"));
    }

    /** The browser comes back from EAAGuard. @param array<string, string> $parameters */
    protected function comeBack(array $parameters): string
    {
        return $this->target(fn () => $this->page($parameters));
    }

    /** What the page says after a button, without its other parts. */
    protected function message(): string
    {
        $message = get_transient('eaaguard_message_' . get_current_user_id());
        return is_array($message) ? ($message['is_good'] ? 'good: ' : 'bad: ') . $message['text'] : '';
    }

    private function target(callable $do): string
    {
        try {
            $do();
        } catch (Redirected $redirected) {
            return $redirected->url;
        }
        self::fail('The browser was not sent on');
    }
}
