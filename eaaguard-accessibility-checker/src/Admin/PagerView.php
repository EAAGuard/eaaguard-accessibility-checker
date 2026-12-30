<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** Links to the parts of a long list. */
final class PagerView
{
    private const PART = 20;

    /** @param array<string, string> $parameters of the page the list is on */
    public function show(int $offset, int $total, ?int $next, array $parameters = []): void
    {
        if ($offset === 0 && $next === null) {
            return;
        }
        ?>
        <nav class="eaaguard-actions" aria-label="<?php esc_attr_e('Parts of the list', 'eaaguard-accessibility-checker'); ?>">
            <?php
            if ($offset > 0) {
                $this->link(__('Previous', 'eaaguard-accessibility-checker'), $parameters, max(0, $offset - self::PART));
            }
            /* translators: 1: number of the first line shown, 2: number of the last one, 3: number of all lines */
            echo '<span>' . esc_html(sprintf(__('%1$d to %2$d of %3$d', 'eaaguard-accessibility-checker'), $offset + 1, $next ?? $total, $total)) . '</span>';
            if ($next !== null) {
                $this->link(__('Next', 'eaaguard-accessibility-checker'), $parameters, $next);
            }
            ?>
        </nav>
        <?php
    }

    /** @param array<string, string> $parameters */
    private function link(string $text, array $parameters, int $offset): void
    {
        printf('<a class="button" href="%s">%s</a>', esc_url(Screen::url($parameters + [Screen::OFFSET => $offset])), esc_html($text));
    }
}
