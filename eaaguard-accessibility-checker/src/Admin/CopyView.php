<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** A copy of a connected website has brought its key along. It belongs to the original, so the copy does not use it. */
final class CopyView
{
    public function show(string $original): void
    {
        /* translators: %s: address of a website */
        Message::box('info', sprintf(__('This is a copy of %s, or the website has moved. The connection was made for that address and is not used here.', 'eaaguard-accessibility-checker'), $original));
        ?>
        <p><?php esc_html_e('To see results for this address, connect it separately. The original stays connected.', 'eaaguard-accessibility-checker'); ?></p>
        <div class="eaaguard-actions">
            <?php
            Action::Connect->button(__('Connect this website', 'eaaguard-accessibility-checker'), true);
            Action::Disconnect->button(__('Remove the connection from this copy', 'eaaguard-accessibility-checker'));
            ?>
        </div>
        <?php
    }
}
