<?php

namespace Mixality\Reporter\Support;

/**
 * Outcome of a call to the Mixality app. Carries no raw response text.
 */
final class ApiResult
{
    /**
     * @param  array<string, list<string>>  $errors  field => messages (422 only)
     * @param  list<array<string, mixed>>  $requests
     */
    public function __construct(
        public readonly bool $ok,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        public readonly array $errors = [],
        public readonly array $requests = [],
        public readonly ?string $exceptionClass = null,
        public readonly bool $notConfigured = false,
        public readonly bool $duplicate = false,
        /** Detail one request with cards (detail and actions, package 0.4). */
        public readonly ?array $request = null,
        /** Raw JSON of the window calls (package 0.6); always goes through WindowData. */
        public readonly array $data = [],
    ) {
    }
}
