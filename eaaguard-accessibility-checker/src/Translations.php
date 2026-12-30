<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker;

/** The languages delivered with the plugin. Every form of a language gets it: the German of Austria is still German. */
final class Translations
{
    private const DOMAIN = 'eaaguard-accessibility-checker';
    private const FILES = ['de' => 'de_DE', 'fr' => 'fr_FR', 'es' => 'es_ES', 'it' => 'it_IT', 'nl' => 'nl_NL'];

    public function __construct(
        private readonly string $folder,
    ) {
    }

    public function load(): void
    {
        $locale = determine_locale();
        $file = self::FILES[substr($locale, 0, 2)] ?? null;
        if ($file !== null) {
            load_textdomain(self::DOMAIN, "{$this->folder}/" . self::DOMAIN . "-{$file}.mo", $locale);
        }
    }
}
