<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Results\Results;

/** The latest scan in figures, for the page of the plugin and for the box on the dashboard. */
final class FiguresView
{
    /** @param array<string, mixed> $overview */
    public function show(array $overview): void
    {
        $scan = $overview['latest_scan'];
        if (Results::isScanning($overview)) {
            $this->running($overview['website']['scan_job']);
        } elseif (($overview['website']['scan_job']['status'] ?? null) === 'failed') {
            Message::box('error', __('The last scan did not finish. You can see the reason in your account.', 'eaaguard-accessibility-checker'));
        }
        if ($scan === null) {
            echo '<p>' . esc_html__('There is no result yet.', 'eaaguard-accessibility-checker') . '</p>';
            return;
        }
        ?>
        <dl class="eaaguard-figures">
            <?php
            foreach (Severity::cases() as $severity) {
                $this->figure($severity->problems(), number_format_i18n((int) $scan["{$severity->value}_count"]));
            }
            $this->figure(__('Pages checked', 'eaaguard-accessibility-checker'), number_format_i18n((int) $scan['pages_scanned']));
            $this->figure(__('Date of the scan', 'eaaguard-accessibility-checker'), Moment::of((string) $scan['finished_at']));
            ?>
        </dl>
        <?php
        if ((int) $scan['pages_failed'] > 0) {
            /* translators: %s: number of pages */
            echo '<p>' . esc_html(sprintf(_n('%s page did not open.', '%s pages did not open.', (int) $scan['pages_failed'], 'eaaguard-accessibility-checker'), number_format_i18n((int) $scan['pages_failed']))) . '</p>';
        }
    }

    /** @param array<string, mixed> $job */
    private function running(array $job): void
    {
        $planned = (int) $job['pages_planned'];
        Message::box('info', $job['status'] === 'running' && $planned > 0
            /* translators: 1: number of pages checked, 2: number of pages to check */
            ? sprintf(__('A scan is running: %1$s of %2$s pages checked.', 'eaaguard-accessibility-checker'), number_format_i18n((int) $job['pages_checked']), number_format_i18n($planned))
            : __('A scan is waiting to start.', 'eaaguard-accessibility-checker'));
    }

    private function figure(string $name, string $value): void
    {
        printf('<div><dt>%s</dt><dd>%s</dd></div>', esc_html($name), esc_html($value));
    }
}
