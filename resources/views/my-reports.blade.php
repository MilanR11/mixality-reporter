<!DOCTYPE html>
<html lang="{{ config('mixality-reporter.locale', 'sk') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \Mixality\Reporter\Support\Text::get('my_reports.title') }}</title>
    <style>
        body{margin:0;padding:2rem 1rem;font:15px/1.5 system-ui,sans-serif;color:#111827;background:#f9fafb}
        main{max-width:48rem;margin:0 auto}
        table{width:100%;border-collapse:collapse;background:#fff}
        th,td{padding:.6rem .75rem;border-bottom:1px solid #e5e7eb;text-align:left}
        .err{padding:.6rem .75rem;border-radius:.4rem;background:#fee2e2;color:#7f1d1d}
    </style>
</head>
<body>
<main>
    <h1>{{ \Mixality\Reporter\Support\Text::get('my_reports.title') }}</h1>

    @if ($error)
        <p class="err">{{ $error }}</p>
    @elseif (count($requests) === 0)
        <p>{{ \Mixality\Reporter\Support\Text::get('my_reports.empty') }}</p>
    @else
        <table>
            <thead>
            <tr>
                <th>{{ \Mixality\Reporter\Support\Text::get('my_reports.name') }}</th>
                <th>{{ \Mixality\Reporter\Support\Text::get('my_reports.status') }}</th>
                <th>{{ \Mixality\Reporter\Support\Text::get('my_reports.date') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($requests as $row)
                <tr>
                    <td>{{ $row['title'] }}</td>
                    <td>{{ $row['status_label'] }}</td>
                    <td>
                        @php
                            try { $date = \Illuminate\Support\Carbon::parse($row['created_at'])->setTimezone($timezone)->format('d.m.Y H:i'); }
                            catch (\Throwable) { $date = ''; }
                        @endphp
                        {{ $date }}
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <p><a href="{{ url()->previous() }}">{{ \Mixality\Reporter\Support\Text::get('my_reports.back') }}</a></p>
</main>
</body>
</html>
