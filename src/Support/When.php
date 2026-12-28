<?php

namespace Mixality\Reporter\Support;

use Illuminate\Support\Carbon;
use Throwable;

/** Dates for people: "Dnes", "Včera", otherwise the date; in the time zone of the site. */
final class When
{
    public static function day(mixed $value): string
    {
        return ($at = self::parse($value)) === null ? '' : match (true) {
            $at->isToday() => Text::get('window.today'),
            $at->isYesterday() => Text::get('window.yesterday'),
            default => $at->format('j. n. Y'),
        };
    }

    public static function time(mixed $value): string
    {
        return ($at = self::parse($value)) === null ? '' : ($at->isToday() ? $at->format('H:i') : $at->format('j. n. H:i'));
    }

    private static function parse(mixed $value): ?Carbon
    {
        try {
            return is_string($value) && $value !== '' ? Carbon::parse($value)->setTimezone((string) (config('mixality-reporter.timezone') ?: config('app.timezone'))) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
