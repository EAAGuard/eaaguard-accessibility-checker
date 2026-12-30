<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** One cause with all its places, and from each the way to the editor. */
final class ProblemView
{
    public function __construct(
        private readonly PagerView $pager,
    ) {
    }

    /** @param array<string, mixed> $details */
    public function show(string $id, array $details, int $offset): void
    {
        $problem = $details['problem'];
        $language = (string) $details['scan']['report_locale'];
        $checked = (int) $details['scan']['pages_scanned'];
        ?>
        <p><a href="<?php echo esc_url(Screen::url()); ?>"><?php esc_html_e('Back to all problems', 'eaaguard-accessibility-checker'); ?></a></p>
        <h2 lang="<?php echo esc_attr($language); ?>"><?php echo esc_html((string) $problem['what_is_wrong']); ?></h2>
        <p>
            <?php
            $places = (int) $problem['places'];
            $pages = (int) $problem['pages'];
            /* translators: %s: number of places */
            $inPlaces = sprintf(_n('%s place', '%s places', $places, 'eaaguard-accessibility-checker'), number_format_i18n($places));
            /* translators: %s: number of pages */
            $onPages = sprintf(_n('%s page', '%s pages', $pages, 'eaaguard-accessibility-checker'), number_format_i18n($pages));
            /* translators: 1: severity, for example "Serious", 2: for example "12 places", 3: for example "4 pages" */
            echo esc_html(sprintf(__('%1$s, %2$s on %3$s.', 'eaaguard-accessibility-checker'), Severity::from((string) $problem['severity'])->name(), $inPlaces, $onPages)) . ' ';
            ?>
            <a href="<?php echo esc_url((string) $problem['explanation']); ?>"><?php esc_html_e('Explanation of the rule (in English)', 'eaaguard-accessibility-checker'); ?></a>
        </p>
        <?php
        if ($checked > 1 && $pages === $checked) {
            Message::box('info', __('This problem is on every checked page. It is probably in the theme or in a plugin.', 'eaaguard-accessibility-checker'));
        }
        if (isset($problem['why_not_a_problem'])) {
            /* translators: %s: a reason somebody has written */
            Message::box('info', sprintf(__('Marked in your account as not a problem: %s', 'eaaguard-accessibility-checker'), $problem['why_not_a_problem']));
        }
        echo '<ol class="eaaguard-places" start="' . (int) ($offset + 1) . '">';
        foreach ($details['places'] as $place) {
            $this->place($place, $language);
        }
        echo '</ol>';
        $this->pager->show($offset, (int) $details['total'], $details['next_offset'] ?? null, [Screen::PROBLEM => $id]);
    }

    /** @param array<string, ?string> $place */
    private function place(array $place, string $language): void
    {
        $page = (string) $place['page'];
        $post = url_to_postid($page);
        $view = match ($place['view'] ?? null) {
            'phone' => __('Only on phones', 'eaaguard-accessibility-checker'),
            'desktop' => __('Only on computers', 'eaaguard-accessibility-checker'),
            default => null,
        };
        ?>
        <li>
            <p>
                <a href="<?php echo esc_url($page); ?>"><?php echo esc_html($page); ?></a>
                <?php if ($post !== 0 && current_user_can('edit_post', $post)) : ?>
                    <a class="button button-small" href="<?php echo esc_url((string) get_edit_post_link($post)); ?>">
                        <?php esc_html_e('Edit this page', 'eaaguard-accessibility-checker'); ?>
                        <span class="screen-reader-text"><?php echo esc_html(get_the_title($post)); ?></span>
                    </a>
                <?php endif; ?>
            </p>
            <?php if ($view !== null) : ?>
                <p><strong><?php echo esc_html($view); ?></strong></p>
            <?php endif; ?>
            <pre><code><?php echo esc_html((string) $place['html']); ?></code></pre>
            <p class="eaaguard-change" lang="<?php echo esc_attr($language); ?>"><?php echo esc_html((string) $place['what_to_change']); ?></p>
            <p><?php esc_html_e('Element:', 'eaaguard-accessibility-checker'); ?> <code><?php echo esc_html((string) $place['selector']); ?></code></p>
        </li>
        <?php
    }
}
