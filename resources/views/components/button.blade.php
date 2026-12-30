@include('mixality-reporter::partials.window-style')
@include('mixality-reporter::partials.editor')

<div data-mxr-root wire:ignore
     data-action="{{ $action }}"
     data-csrf="{{ csrf_token() }}"
     @if ($pageToken) data-page-ctx="{{ $pageToken }}" @endif
     data-home-url="{{ $homeUrl }}"
     data-chat-url="{{ $chatUrl }}"
     data-callback-url="{{ $callbackUrl }}"
     data-order-url="{{ $orderUrl }}"
     data-agreement-url="{{ $agreementUrl }}"
     data-news-url="{{ $newsUrl }}"
     data-file-url="{{ $fileUrl }}"
     @if ($myReportsUrl)
     data-reports-url="{{ $reportsDataUrl }}"
     data-seen-url="{{ $reportsSeenUrl }}"
     data-detail-url="{{ $detailUrl }}"
     data-action-url="{{ $actionUrl }}"
     data-image-url="{{ $imageUrl }}"
     @endif
     data-user-name="{{ $userName }}"
     @if ($scopeAll) data-scope-all="1" @endif
     @if ($auto) data-auto="1" data-back-url="{{ $backUrl }}" @endif
     data-accept="{{ '.'.implode(',.', $extensions) }}"
     data-max-files="{{ $maxFiles }}"
     data-max-file-bytes="{{ $maxFileBytes }}"
     data-max-total-bytes="{{ $maxTotalBytes }}"
     data-screenshot-name="{{ $screenshotName }}"
     data-messages="{{ json_encode($texts, JSON_UNESCAPED_UNICODE) }}">
    <button type="button" class="mxr-fab" data-mxr-open aria-haspopup="dialog" aria-label="{{ $t('button') }}" title="{{ $t('button') }}" data-label="{{ $t('button') }}">@include('mixality-reporter::partials.logo')<span class="mxr-badge" data-mxr-badge aria-hidden="true" hidden></span></button>

    <dialog class="mxr-win" data-mxr-dialog data-size="small" aria-label="{{ $t('button') }}">
        <div class="mxr-side" data-mxr-side></div>
        <div class="mxr-main" data-mxr-main></div>
    </dialog>
</div>
@include('mixality-reporter::partials.window-script')
@include('mixality-reporter::partials.tab-script')
