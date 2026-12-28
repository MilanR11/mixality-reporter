<?php

namespace Mixality\Reporter\Support;

/**
 * The form has no title: it is the first sentence of the text.
 */
final class Title
{
    private const MAX = 90;

    public static function from(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) (preg_split('/\R/u', trim($text), 2)[0] ?? '')));
        $sentence = preg_match('/^(.{8,}?)[.!?](?:\s|$)/u', $text, $m) ? $m[1] : $text;
        if (mb_strlen($sentence) <= self::MAX) {
            return $sentence;
        }
        $cut = mb_substr($sentence, 0, self::MAX);

        return rtrim(mb_strrpos($cut, ' ') > 40 ? mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')) : $cut, ' ,;:-').'…';
    }
}
