<?php

namespace Mixality\Reporter\Support;

/**
 * Answers of the app for the window (home, chat, agreement) → only the known fields, cut and with formatted dates.
 */
final class WindowData
{
    /** @return array<string, mixed> */
    public static function home(array $d): array
    {
        $map = fn (mixed $v) => is_array($v) ? $v : [];
        $site = $map($d['site'] ?? null);
        $m = $map($d['maintenance'] ?? null);
        $f = $map($d['features'] ?? null);
        $c = $map($d['contact'] ?? null);
        $chat = $map($d['chat'] ?? null);

        return [
            'site' => $site === [] ? null : ['ok' => ($site['ok'] ?? false) === true, 'text' => self::text($site['text'] ?? null, 200)],
            'maintenance' => self::text($m['text'] ?? null, 500) === '' ? null
                : ['text' => self::text($m['text'], 500), 'from' => When::time($m['from'] ?? null), 'to' => When::time($m['to'] ?? null)],
            'news_on' => ($f['news'] ?? false) === true,
            'chat' => $chat === [] ? null : ['on' => ($chat['on'] ?? false) === true, 'left' => max(0, (int) ($chat['left'] ?? 0))],
            'questions' => self::rows($d['questions'] ?? null, 6, fn (array $q) => ['id' => (int) ($q['id'] ?? 0), 'question' => self::text($q['question'] ?? null, 300)]),
            'news' => self::rows($d['news'] ?? null, 20, fn (array $n) => ['id' => (int) ($n['id'] ?? 0), 'title' => self::text($n['title'] ?? null, 160),
                'text' => self::text($n['text'] ?? null, 1000), 'at' => When::day($n['at'] ?? null), 'image' => ($n['image'] ?? false) === true]),
            'contact' => $c === [] ? null : ['phone' => self::phone($c['phone'] ?? null), 'hours' => self::text($c['hours'] ?? null, 120),
                'email' => filter_var($c['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null, 'agreement' => When::day($c['agreement'] ?? null)],
        ];
    }

    /**
     * @param  list<string>  $sent  ids of prepared reports which were already sent
     * @return array{messages: list<array<string, mixed>>, left: int}
     */
    public static function chat(array $d, array $sent = []): array
    {
        return ['left' => max(0, (int) ($d['left'] ?? 0)), 'messages' => self::rows($d['messages'] ?? null, 100, function (array $m) use ($sent) {
            $draft = is_array($m['draft'] ?? null) ? $m['draft'] : null;

            return [
                'id' => self::text($m['id'] ?? null, 20), 'from' => in_array($m['from'] ?? null, ['me', 'mixo', 'milan'], true) ? $m['from'] : 'mixo',
                'text' => self::text($m['text'] ?? null, 5000), 'at' => When::time($m['at'] ?? null), 'waiting' => ($m['waiting'] ?? false) === true,
                'rate' => ($m['rate'] ?? false) === true, 'helpful' => is_bool($m['helpful'] ?? null) ? $m['helpful'] : null,
                'hand' => self::text($m['hand'] ?? null, 20),
                'ref' => preg_match('/^[0-9a-f]{32}$/', self::text($m['ref'] ?? null, 32)) ? $m['ref'] : null,
                'draft' => $draft === null ? null : ['kind' => ($draft['kind'] ?? null) === 'change' ? 'change' : 'bug', 'title' => self::text($draft['title'] ?? null, 200), 'text' => self::text($draft['text'] ?? null, 5000), 'sent' => in_array($m['id'] ?? null, $sent, true)],
            ];
        })];
    }

    /** @return array{at: string, documents: list<array{title: string, text: string}>} */
    public static function agreement(array $d): array
    {
        return ['at' => When::day($d['approved_at'] ?? null), 'documents' => self::rows($d['documents'] ?? null, 20,
            fn (array $x) => ['title' => self::text($x['title'] ?? null, 255), 'text' => self::text($x['text'] ?? null, 40000)])];
    }

    /** @return list<array<string, mixed>> */
    private static function rows(mixed $value, int $max, callable $map): array
    {
        return array_map($map, array_slice(array_values(array_filter(is_array($value) ? $value : [], 'is_array')), 0, $max));
    }

    private static function text(mixed $value, int $max): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, $max) : '';
    }

    private static function phone(mixed $value): ?string
    {
        $phone = self::text($value, 40);

        return preg_match('/^\+?[0-9 \/().-]{6,40}$/', $phone) ? $phone : null;
    }
}
