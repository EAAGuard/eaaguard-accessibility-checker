<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** One sentence for the person who pressed a button, shown on the next screen and then forgotten. */
final class Message
{
    private const PREFIX = 'eaaguard_message_';

    public function keep(bool $isGood, string $text): void
    {
        set_transient(self::PREFIX . get_current_user_id(), ['is_good' => $isGood, 'text' => $text], MINUTE_IN_SECONDS);
    }

    public function show(): void
    {
        $message = get_transient(self::PREFIX . get_current_user_id());
        if (is_array($message)) {
            delete_transient(self::PREFIX . get_current_user_id());
            self::box($message['is_good'] ? 'success' : 'error', $message['text']);
        }
    }

    /** @param 'success'|'error'|'warning'|'info' $kind */
    public static function box(string $kind, string $text): void
    {
        printf('<div class="notice notice-%s" role="%s"><p>%s</p></div>', esc_attr($kind), $kind === 'error' ? 'alert' : 'status', esc_html($text));
    }
}
