<!DOCTYPE html>
<html lang="{{ config('mixality-reporter.locale', 'sk') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \Mixality\Reporter\Support\Text::get('my_reports.title') }}</title>
    <style>
        body{margin:0;padding:1.5rem 1rem;font:15px/1.5 system-ui,sans-serif;color:#111827;background:#f9fafb}
        main{max-width:48rem;margin:0 auto}
        h1{font-size:1.4rem;margin:0 0 1rem}
        .mxr-back{display:inline-block;padding:.5rem 0}
    </style>
    @include('mixality-reporter::partials.reports-assets')
</head>
<body>
<main data-mxr-page
      data-data-url="{{ $dataUrl }}"
      data-seen-url="{{ $seenUrl }}"
      data-csrf="{{ csrf_token() }}"
      data-messages="{{ json_encode([
          'new' => \Mixality\Reporter\Support\Text::get('my_reports.new'),
          'number' => \Mixality\Reporter\Support\Text::get('my_reports.number'),
          'history' => \Mixality\Reporter\Support\Text::get('my_reports.history'),
          'replies' => \Mixality\Reporter\Support\Text::get('my_reports.replies'),
          'rejection' => \Mixality\Reporter\Support\Text::get('my_reports.rejection'),
          'empty' => \Mixality\Reporter\Support\Text::get('my_reports.empty'),
          'unavailable' => \Mixality\Reporter\Support\Text::get('my_reports.unavailable'),
      ], JSON_UNESCAPED_UNICODE) }}">
    <h1>{{ \Mixality\Reporter\Support\Text::get('my_reports.title') }}</h1>

    @if ($error)
        <p class="mxr-note mxr-bad">{{ $error }}</p>
    @else
        <div data-mxr-list>
            <p>{{ \Mixality\Reporter\Support\Text::get('my_reports.loading') }}</p>
        </div>
        <noscript><p class="mxr-note mxr-bad">{{ \Mixality\Reporter\Support\Text::get('my_reports.no_js') }}</p></noscript>
    @endif

    <p><a class="mxr-back" href="{{ url()->previous() }}">{{ \Mixality\Reporter\Support\Text::get('my_reports.back') }}</a></p>
</main>
@unless ($error)
<script>
(function () {
    var root = document.querySelector('[data-mxr-page]');
    var box = root.querySelector('[data-mxr-list]');
    var msg = JSON.parse(root.dataset.messages || '{}');
    // Opening the page = opening the list: after drawing, everything counts as seen.
    window.mxrReports.load(root.dataset.dataUrl).then(function (data) {
        window.mxrReports.render(box, data, msg);
        if (data && data.ok) { window.mxrReports.markSeen(root.dataset.seenUrl, root.dataset.csrf); }
    });
})();
</script>
@endunless
</body>
</html>
