<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** Puts the page into the menu, and its style only where the plugin shows something. */
final class Menu
{
    public function __construct(
        private readonly Page $page,
        private readonly Actions $actions,
        private readonly string $file,
        private readonly string $version,
    ) {
    }

    public function add(): void
    {
        add_menu_page(__('EAAGuard Accessibility Checker', 'eaaguard-accessibility-checker'), 'EAAGuard', Screen::RIGHT, Screen::SLUG, $this->page->show(...), 'dashicons-universal-access-alt', 81);
        add_action('load-' . Screen::HOOK, $this->actions->finishConnecting(...));
    }

    public function addStyle(string $hook): void
    {
        if (in_array($hook, [Screen::HOOK, 'index.php'], true)) {
            wp_enqueue_style('eaaguard-admin', plugins_url('assets/admin.css', $this->file), [], $this->version);
        }
    }

    /**
     * @param array<string, string> $links
     * @return array<string, string> with the page of the plugin first, for the list of the plugins
     */
    public function addLink(array $links): array
    {
        return ['eaaguard' => sprintf('<a href="%s">%s</a>', esc_url(Screen::url()), esc_html__('Open', 'eaaguard-accessibility-checker'))] + $links;
    }
}
