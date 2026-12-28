@php($text = fn (string $key) => \Mixality\Reporter\Support\Text::get($key))
<!DOCTYPE html>
<html lang="{{ config('mixality-reporter.locale', 'sk') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $text('my_reports.title') }}</title>
    <style>
        body{margin:0;padding:1.5rem 1rem;font:16px/1.5 system-ui,sans-serif;color:#0b203d;background:#f3f7fd}
        main{max-width:48rem;margin:0 auto}
        h1{font-size:1.4rem;margin:0 0 1rem}
        a{color:#1846c9}
        .mxr-fab{display:none!important}
        @@media (prefers-color-scheme:dark){body{color:#e8f0ff;background:#071530}a{color:#9fc2ff}}
    </style>
</head>
<body>
<main>
    <h1>{{ $text('my_reports.title') }}</h1>
    @if ($error)
        <p>{{ $error }}</p>
    @else
        <noscript><p>{{ $text('my_reports.no_js') }}</p></noscript>
    @endif
    <p><a href="{{ $backUrl }}">{{ $text('my_reports.back') }}</a></p>
</main>
@unless ($error)
    {{-- the same window as over the site; closing it goes back --}}
    {!! (new \Mixality\Reporter\View\Components\Button(auto: true, backUrl: $backUrl))->render()->render() !!}
@endunless
</body>
</html>
