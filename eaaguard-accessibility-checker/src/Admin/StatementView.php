<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\Addresses;
use EAAGuard\AccessibilityChecker\Statement\StatementPages;

/** From the draft of the accessibility statement in the account to a page of this website. */
final class StatementView
{
    public function __construct(
        private readonly Addresses $addresses,
        private readonly StatementPages $pages,
    ) {
    }

    /** @param array<string, mixed> $overview */
    public function show(array $overview): void
    {
        $account = $this->addresses->statements((string) $overview['website']['uuid']);
        echo '<h2>' . esc_html__('Accessibility statement', 'eaaguard-accessibility-checker') . '</h2>';
        if ($overview['statement_languages'] === []) {
            ?>
            <p><?php esc_html_e('There is no draft in your account yet. Create one there from the latest scan, and you can turn it into a page here.', 'eaaguard-accessibility-checker'); ?></p>
            <p><a class="button" href="<?php echo esc_url($account); ?>"><?php esc_html_e('Create a draft in your account', 'eaaguard-accessibility-checker'); ?></a></p>
            <?php
            return;
        }
        ?>
        <p><?php esc_html_e('The plugin can create a page from the draft in your account. The page stays a draft until you publish it. Before that, read it, complete it and remove the note at the top.', 'eaaguard-accessibility-checker'); ?></p>
        <ul class="eaaguard-statements">
            <?php foreach ($overview['statement_languages'] as $language) : ?>
                <li><?php $this->language((string) $language); ?></li>
            <?php endforeach; ?>
        </ul>
        <p><a href="<?php echo esc_url($account); ?>"><?php esc_html_e('Change the draft in your account', 'eaaguard-accessibility-checker'); ?></a></p>
        <?php
    }

    private function language(string $language): void
    {
        $name = self::nameOf($language);
        $page = $this->pages->latest($language);
        /* translators: %s: name of a language */
        Action::CreateStatement->button(sprintf($page === null ? __('Create a draft page: %s', 'eaaguard-accessibility-checker') : __('Create a new draft page: %s', 'eaaguard-accessibility-checker'), $name), false, ['language' => $language]);
        if ($page !== null) {
            /* translators: %s: name of a language */
            printf('<a href="%s">%s</a>', esc_url((string) get_edit_post_link($page)), esc_html(sprintf(__('Open the page: %s', 'eaaguard-accessibility-checker'), $name)));
        }
    }

    /** The languages EAAGuard writes statements in. A newer one is shown by its code until the plugin knows it. */
    private static function nameOf(string $language): string
    {
        return match ($language) {
            'en' => __('English', 'eaaguard-accessibility-checker'),
            'de' => __('German', 'eaaguard-accessibility-checker'),
            'fr' => __('French', 'eaaguard-accessibility-checker'),
            'es' => __('Spanish', 'eaaguard-accessibility-checker'),
            'it' => __('Italian', 'eaaguard-accessibility-checker'),
            'nl' => __('Dutch', 'eaaguard-accessibility-checker'),
            default => $language,
        };
    }
}
