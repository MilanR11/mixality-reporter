<?php

namespace Mixality\Reporter\Support;

/**
 * Package texts, always in the locale from the package config (not the locale of the site).
 */
final class Text
{
    public static function get(string $key, array $replace = []): string
    {
        $locale = (string) config('mixality-reporter.locale', 'sk');
        $value = trans('mixality-reporter::messages.'.$key, $replace, $locale);

        return is_string($value) ? $value : $key;
    }
}
