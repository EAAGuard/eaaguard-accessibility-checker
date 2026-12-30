<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\ApiException;
use EAAGuard\AccessibilityChecker\Connection\ConnectionStore;
use EAAGuard\AccessibilityChecker\Connection\Website;
use EAAGuard\AccessibilityChecker\Results\Results;

/** The figures on the dashboard of WordPress, only for a connected website. Whoever does not want the box hides it there. */
final class DashboardBox
{
    public function __construct(
        private readonly ConnectionStore $store,
        private readonly Results $results,
        private readonly FiguresView $figures,
    ) {
    }

    public function add(): void
    {
        $connection = $this->store->read();
        if ($connection !== null && Website::here()->isAt($connection->address) && current_user_can(Screen::RIGHT)) {
            wp_add_dashboard_widget('eaaguard_results', __('Accessibility: latest scan', 'eaaguard-accessibility-checker'), fn () => $this->show($connection->key));
        }
    }

    private function show(string $key): void
    {
        try {
            $this->figures->show($this->results->overview($key)->data);
        } catch (ApiException $e) {
            echo '<p>' . esc_html(FailureText::of($e->failure)) . '</p>';
        }
        printf('<p><a href="%s">%s</a></p>', esc_url(Screen::url()), esc_html__('Show the problems', 'eaaguard-accessibility-checker'));
    }
}
