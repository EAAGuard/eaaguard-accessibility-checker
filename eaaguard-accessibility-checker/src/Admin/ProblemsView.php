<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** The causes of the latest scan. Their names are in the language of the report, which may differ from the one of the admin area. */
final class ProblemsView
{
    public function __construct(
        private readonly PagerView $pager,
    ) {
    }

    /** @param array<string, mixed> $list */
    public function show(array $list, int $offset): void
    {
        echo '<h2>' . esc_html__('Problems', 'eaaguard-accessibility-checker') . '</h2>';
        if ($list['problems'] === []) {
            echo '<p>' . esc_html__('The latest scan found no problems. An automatic check cannot find everything, so a person still has to look at the pages.', 'eaaguard-accessibility-checker') . '</p>';
            return;
        }
        $columns = [__('Problem', 'eaaguard-accessibility-checker'), __('Severity', 'eaaguard-accessibility-checker'), __('Places', 'eaaguard-accessibility-checker'), __('Pages', 'eaaguard-accessibility-checker'), __('State', 'eaaguard-accessibility-checker')];
        ?>
        <p><?php esc_html_e('Places with the same cause are grouped together, because one change usually repairs them all.', 'eaaguard-accessibility-checker'); ?></p>
        <table class="widefat striped eaaguard-table">
            <thead><tr>
                <?php
                foreach ($columns as $column) {
                    echo '<th scope="col">' . esc_html($column) . '</th>';
                }
                ?>
            </tr></thead>
            <tbody>
                <?php foreach ($list['problems'] as $problem) : ?>
                    <tr>
                        <th scope="row" data-column="<?php echo esc_attr($columns[0]); ?>">
                            <a href="<?php echo esc_url(Screen::url([Screen::PROBLEM => (string) $problem['problem_id']])); ?>" lang="<?php echo esc_attr((string) $list['scan']['report_locale']); ?>"><?php echo esc_html((string) $problem['what_is_wrong']); ?></a>
                            <?php if ((string) $problem['cause'] !== '') : ?>
                                <br><code><?php echo esc_html((string) $problem['cause']); ?></code>
                            <?php endif; ?>
                        </th>
                        <td data-column="<?php echo esc_attr($columns[1]); ?>"><?php echo esc_html(Severity::from((string) $problem['severity'])->name()); ?></td>
                        <td data-column="<?php echo esc_attr($columns[2]); ?>"><?php echo esc_html(number_format_i18n((int) $problem['places'])); ?></td>
                        <td data-column="<?php echo esc_attr($columns[3]); ?>"><?php echo esc_html(number_format_i18n((int) $problem['pages'])); ?></td>
                        <td data-column="<?php echo esc_attr($columns[4]); ?>"><?php echo esc_html(self::state($problem['state'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        $this->pager->show($offset, (int) $list['total'], $list['next_offset'] ?? null);
    }

    /** What was decided about it in the account; most problems are simply open. */
    public static function state(mixed $state): string
    {
        return match ($state) {
            'repaired' => __('Marked as repaired', 'eaaguard-accessibility-checker'),
            'confirmed' => __('Repaired', 'eaaguard-accessibility-checker'),
            'not_looked_at' => __('Not checked yet', 'eaaguard-accessibility-checker'),
            'back' => __('Still there', 'eaaguard-accessibility-checker'),
            'not_a_problem' => __('Not a problem', 'eaaguard-accessibility-checker'),
            default => _x('Open', 'state of a problem', 'eaaguard-accessibility-checker'),
        };
    }
}
