<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

/** Dates as this website writes them, in its time zone. */
final class Moment
{
    /** @param string $utc as EAAGuard sends it, "2026-12-30 14:05:00" */
    public static function of(string $utc): string
    {
        return self::at((int) strtotime("{$utc} UTC"));
    }

    public static function at(int $timestamp): string
    {
        return (string) wp_date(get_option('date_format') . ', ' . get_option('time_format'), $timestamp);
    }
}
