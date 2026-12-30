<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** Everything a button of the plugin can do. */
enum Action: string
{
    case Connect = 'eaaguard_connect';
    case Disconnect = 'eaaguard_disconnect';
    case Confirm = 'eaaguard_confirm';
    case StartScan = 'eaaguard_start_scan';
    case Refresh = 'eaaguard_refresh';
    case CreateStatement = 'eaaguard_create_statement';

    /** @param array<string, string> $fields */
    public function button(string $label, bool $isMain = false, array $fields = []): void
    {
        printf('<form method="post" action="%s" class="eaaguard-action"><input type="hidden" name="action" value="%s">', esc_url(admin_url('admin-post.php')), esc_attr($this->value));
        wp_nonce_field($this->value, '_wpnonce', false);
        foreach ($fields as $name => $value) {
            printf('<input type="hidden" name="%s" value="%s">', esc_attr($name), esc_attr($value));
        }
        printf('<button type="submit" class="button %s">%s</button></form>', $isMain ? 'button-primary' : '', esc_html($label));
    }
}
