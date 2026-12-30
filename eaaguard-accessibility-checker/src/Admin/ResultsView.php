<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\Addresses;
use EAAGuard\AccessibilityChecker\Results\Answer;
use EAAGuard\AccessibilityChecker\Results\Results;

/** The first screen of a connected website. */
final class ResultsView
{
    public function __construct(
        private readonly Addresses $addresses,
        private readonly FiguresView $figures,
        private readonly ProblemsView $problems,
        private readonly StatementView $statement,
    ) {
    }

    /** @param ?array<string, mixed> $list null before the first scan */
    public function show(Answer $overview, ?array $list, int $offset): void
    {
        $data = $overview->data;
        $this->figures->show($data);
        $this->scans($data);
        ?>
        <div class="eaaguard-actions">
            <?php
            if (!Results::isScanning($data) && $data['plan']['own_scans']['used'] < $data['plan']['own_scans']['limit']) {
                Action::StartScan->button(__('Start a scan', 'eaaguard-accessibility-checker'), true);
            }
            Action::Refresh->button(__('Refresh', 'eaaguard-accessibility-checker'));
            ?>
            <a class="button" href="<?php echo esc_url($this->addresses->website((string) $data['website']['uuid'])); ?>"><?php esc_html_e('Open in EAAGuard', 'eaaguard-accessibility-checker'); ?></a>
        </div>
        <?php
        /* translators: %s: date and time */
        echo '<p class="description">' . esc_html(sprintf(__('Last updated: %s.', 'eaaguard-accessibility-checker'), Moment::at($overview->receivedAt))) . '</p>';
        if ($list !== null) {
            $this->problems->show($list, $offset);
        }
        $this->statement->show($data);
        ?>
        <h2><?php esc_html_e('Connection', 'eaaguard-accessibility-checker'); ?></h2>
        <p>
            <?php
            /* translators: 1: name of the website in EAAGuard, 2: name of a plan */
            echo esc_html(sprintf(__('Connected to the website "%1$s" in your EAAGuard account (plan: %2$s). If you disconnect, the results stay in the account.', 'eaaguard-accessibility-checker'), $data['website']['name'], $data['plan']['name']));
            ?>
        </p>
        <?php Action::Disconnect->button(__('Disconnect', 'eaaguard-accessibility-checker')); ?>
        <p class="description"><?php esc_html_e('An automatic check finds only the problems that can be detected in the code. A result without problems does not mean that the website complies with the law or with WCAG.', 'eaaguard-accessibility-checker'); ?></p>
        <?php
    }

    /** @param array<string, mixed> $data */
    private function scans(array $data): void
    {
        $own = $data['plan']['own_scans'];
        $left = max(0, $own['limit'] - $own['used']);
        $next = $data['website']['schedule']['next_scan_at'] ?? null;
        echo '<p>';
        if ($next !== null && !$data['website']['is_paused']) {
            /* translators: %s: date and time */
            echo esc_html(sprintf(__('Next scheduled scan: %s.', 'eaaguard-accessibility-checker'), Moment::of((string) $next))) . ' ';
        }
        if ($left > 0) {
            /* translators: 1: scans left, 2: scans of the plan */
            echo esc_html(sprintf(_n('You can still start %1$d of %2$d scan yourself. The limit applies to 30 days.', 'You can still start %1$d of %2$d scans yourself. The limit applies to 30 days.', $own['limit'], 'eaaguard-accessibility-checker'), $left, $own['limit']));
        } else {
            esc_html_e('You have used all the scans you can start yourself within 30 days.', 'eaaguard-accessibility-checker');
            if ($data['plan']['has_higher_plan']) {
                printf(' <a href="%s">%s</a>', esc_url($this->addresses->plans()), esc_html__('A larger plan includes more.', 'eaaguard-accessibility-checker'));
            }
        }
        echo '</p>';
    }
}
