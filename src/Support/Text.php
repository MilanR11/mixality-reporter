<?php

namespace Mixality\Reporter\Support;

/**
 * Package texts, always in the locale from the package config (not the locale of the site).
 */
final class Text
{
    /** @return array<string, mixed> all texts of the package (for the browser) */
    public static function all(): array
    {
        $all = trans('mixality-reporter::messages', [], (string) config('mixality-reporter.locale', 'sk'));

        return is_array($all) ? $all : [];
    }

    public static function get(string $key, array $replace = []): string
    {
        $locale = (string) config('mixality-reporter.locale', 'sk');
        $value = trans('mixality-reporter::messages.'.$key, $replace, $locale);

        return is_string($value) ? $value : $key;
    }
}
