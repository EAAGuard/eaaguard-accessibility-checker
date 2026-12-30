<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Statement;

/** Makes pages of WordPress from the drafts of EAAGuard. They are drafts here too: only the owner publishes them. */
final class StatementPages
{
    /** Marks the pages made here, so that the plugin finds them again. */
    public const META = '_eaaguard_statement';

    /** @return int the new page, 0 when WordPress did not take it */
    public function create(string $language, string $html): int
    {
        // The theme shows the title of the page as its first heading, so the text must not bring a second one.
        $title = preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $found) === 1 ? html_entity_decode(wp_strip_all_tags($found[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        $text = (string) preg_replace('#<h1[^>]*>.*?</h1>#s', '', $html, 1);
        return wp_insert_post(wp_slash([
            'post_type' => 'page',
            'post_status' => 'draft',
            'post_title' => $title,
            'post_content' => wp_kses_post($text),
            'meta_input' => [self::META => $language],
        ]));
    }

    /** @return ?int the newest page made from the draft in this language, null when there is none */
    public function latest(string $language): ?int
    {
        $pages = get_posts([
            'post_type' => 'page',
            'post_status' => ['draft', 'pending', 'private', 'publish', 'future'],
            'meta_key' => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one query on the screen of the plugin
            'meta_value' => $language, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above
            'numberposts' => 1,
            'orderby' => 'ID',
            'order' => 'DESC',
            'fields' => 'ids',
        ]);
        return $pages[0] ?? null;
    }
}
