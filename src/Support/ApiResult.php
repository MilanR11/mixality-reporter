<?php

namespace Mixality\Reporter\Support;

/**
 * Outcome of a call to the Mixality app. Carries no raw response text.
 */
final class ApiResult
{
    /**
     * @param  array<string, list<string>>  $errors  field => messages (422 only)
     * @param  list<array{title: string, status: string, status_label: string, created_at: string}>  $requests
     */
    public function __construct(
        public readonly bool $ok,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        public readonly array $errors = [],
        public readonly array $requests = [],
        public readonly ?string $exceptionClass = null,
        public readonly bool $notConfigured = false,
    ) {
    }
}
