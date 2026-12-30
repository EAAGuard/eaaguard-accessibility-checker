<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\Addresses;
use EAAGuard\AccessibilityChecker\Confirmation\ConfirmationFile;

/** Connected, but EAAGuard does not know yet that the website belongs to the account. */
final class ConfirmationView
{
    public function __construct(
        private readonly Addresses $addresses,
    ) {
    }

    /** @param array<string, mixed> $overview */
    public function show(array $overview): void
    {
        ?>
        <h2><?php esc_html_e('Confirm the website', 'eaaguard-accessibility-checker'); ?></h2>
        <p><?php esc_html_e('Before the first scan EAAGuard checks that this website is yours. For this the plugin has added a small file to the website:', 'eaaguard-accessibility-checker'); ?></p>
        <p><code><?php echo esc_html(ConfirmationFile::PATH); ?></code></p>
        <p><?php esc_html_e('EAAGuard has not been able to read it yet. Perhaps a cache is in the way, the whole website is behind a password, or the server does not pass such addresses on to WordPress. Try again, or confirm the website in your account with a meta tag or a DNS record.', 'eaaguard-accessibility-checker'); ?></p>
        <div class="eaaguard-actions">
            <?php Action::Confirm->button(__('Try again', 'eaaguard-accessibility-checker'), true); ?>
            <a class="button" href="<?php echo esc_url($this->addresses->website((string) $overview['website']['uuid'])); ?>"><?php esc_html_e('Other ways in your account', 'eaaguard-accessibility-checker'); ?></a>
            <?php Action::Refresh->button(__('I have confirmed it there', 'eaaguard-accessibility-checker')); ?>
        </div>
        <?php
    }
}
