<?php

namespace Mixality\Reporter\View\Components;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Mixality\Reporter\Context\PageToken;
use Mixality\Reporter\Support\Limits;
use Mixality\Reporter\Support\Text;

class Button extends Component
{
    /**
     * Rendered only for a logged-in user who passes the gate and only when the package is configured.
     */
    public function shouldRender(): bool
    {
        return auth()->check()
            && Gate::allows((string) config('mixality-reporter.gate', 'mixality-report'))
            && filled(config('mixality-reporter.url'))
            && filled(config('mixality-reporter.key'))
            && filled(config('mixality-reporter.secret'));
    }

    public const REF_PLACEHOLDER = '00000000000000000000000000000000';

    public function render()
    {
        $myReportsUrl = config('mixality-reporter.my_reports') && Route::has('mixality-reporter.index')
            ? route('mixality-reporter.index')
            : null;

        return view('mixality-reporter::components.button', [
            'action' => route('mixality-reporter.store'),
            'kinds' => Limits::KINDS,
            'maxFiles' => Limits::MAX_FILES,
            'maxFileBytes' => Limits::MAX_FILE_BYTES,
            'maxTotalBytes' => Limits::MAX_TOTAL_BYTES,
            'extensions' => Limits::EXTENSIONS,
            'myReportsUrl' => $myReportsUrl,
            'reportsDataUrl' => $myReportsUrl ? route('mixality-reporter.data') : null,
            'reportsSeenUrl' => $myReportsUrl ? route('mixality-reporter.seen') : null,
            // 32 zeros = placeholder of the request's ref, replaced in the browser
            'detailUrl' => $myReportsUrl ? route('mixality-reporter.detail', ['ref' => self::REF_PLACEHOLDER]) : null,
            'actionUrl' => $myReportsUrl ? route('mixality-reporter.action', ['ref' => self::REF_PLACEHOLDER]) : null,
            'imageUrl' => $myReportsUrl ? route('mixality-reporter.image', ['ref' => self::REF_PLACEHOLDER, 'id' => '__ID__']) : null,
            'pageToken' => PageToken::make(request(), auth()->user()),
            'screenshotName' => Limits::SCREENSHOT_NAME,
            't' => fn (string $key, array $replace = []) => Text::get($key, $replace),
        ]);
    }
}
