<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

enum Severity: string
{
    case Critical = 'critical';
    case Serious = 'serious';
    case Moderate = 'moderate';
    case Minor = 'minor';

    public function name(): string
    {
        return match ($this) {
            self::Critical => __('Critical', 'eaaguard-accessibility-checker'),
            self::Serious => __('Serious', 'eaaguard-accessibility-checker'),
            self::Moderate => __('Moderate', 'eaaguard-accessibility-checker'),
            self::Minor => __('Minor', 'eaaguard-accessibility-checker'),
        };
    }

    public function problems(): string
    {
        return match ($this) {
            self::Critical => __('Critical problems', 'eaaguard-accessibility-checker'),
            self::Serious => __('Serious problems', 'eaaguard-accessibility-checker'),
            self::Moderate => __('Moderate problems', 'eaaguard-accessibility-checker'),
            self::Minor => __('Minor problems', 'eaaguard-accessibility-checker'),
        };
    }
}
