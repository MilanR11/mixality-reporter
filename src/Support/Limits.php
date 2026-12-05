<?php

namespace Mixality\Reporter\Support;

/**
 * Limits from docs/api-site.md.
 */
final class Limits
{
    public const KINDS = ['bug', 'change', 'question'];

    public const MAX_TITLE = 255;

    public const MAX_TEXT = 10000;

    public const MAX_URL = 2048;

    public const MAX_FILES = 5;

    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    // The whole request body must stay under ~28 MB (hosting post_max_size 30 MB).
    public const MAX_TOTAL_BYTES = 27 * 1024 * 1024;

    public const MAX_FILE_NAME = 200;

    // The app accepts context up to 16 KB; the package keeps a reserve.
    public const MAX_CONTEXT_BYTES = 15 * 1024;

    // Whole payload limit of the app is 64 kB; the context is dropped above this safety margin.
    public const MAX_PAYLOAD_BYTES = 60000;

    public const SCREENSHOT_NAME = 'snimka-obrazovky';

    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'txt', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'mp4', 'mov', 'webm'];
}
