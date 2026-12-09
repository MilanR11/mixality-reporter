<?php

namespace Mixality\Reporter\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Mixality\Reporter\Context\ContextBuilder;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Errors of the site (exceptions the site reports) go to the Mixality app, so Milan knows before the customer.
 * The same error (class + file + line) is sent at most once per 10 minutes with the number of occurrences.
 * Sending happens after the response (terminating) and never throws: the site must not break because of it.
 * No form data, no query strings, no user data: class, shortened message, place in the code and the URL path.
 */
class ErrorReporter
{
    private const RESEND_AFTER = 600;

    private const MESSAGE_MAX = 500;

    /** @var array<string, array<string, mixed>> errors waiting for the end of the request */
    private array $pending = [];

    private bool $scheduled = false;

    public function __construct(private readonly Client $client, private readonly ContextBuilder $context)
    {
    }

    public function capture(Throwable $e): void
    {
        try {
            if (! config('mixality-reporter.errors', true) || $this->ignored($e)) {
                return;
            }

            $file = $this->relativeFile($e->getFile());
            $fingerprint = sha1(get_class($e).'|'.$file.'|'.$e->getLine());
            $key = 'mixality-reporter:err:'.$fingerprint;
            $now = now()->getTimestamp();

            $state = Cache::get($key);
            $state = is_array($state) ? $state : ['count' => 0, 'first_at' => $now, 'sent_at' => null];
            $state['count']++;
            $state['last_at'] = $now;

            $due = $state['sent_at'] === null || $now - $state['sent_at'] >= self::RESEND_AFTER;
            if ($due) {
                $state['sent_at'] = $now; // also on failure: the next try comes in 10 minutes at the earliest
                $this->pending[$fingerprint] = [
                    'fingerprint' => $fingerprint,
                    'class' => get_class($e),
                    // a database error carries the SQL with values (e-mails, form fields): only its class goes
                    'message' => $e instanceof \Illuminate\Database\QueryException ? '' : $this->message($e->getMessage()),
                    'file' => $file,
                    'line' => $e->getLine(),
                    'url' => $this->url(),
                    'count' => $state['count'],
                    'first_at' => date(DATE_ATOM, $state['first_at']),
                    'last_at' => date(DATE_ATOM, $now),
                    'app_version' => $this->context->appVersion(),
                ];
                $this->schedule();
            }

            Cache::put($key, $state, now()->addDay());
        } catch (Throwable) {
            // Reporting an error must never cause another one.
        }
    }

    /** Sends what is waiting; called after the response. */
    public function flush(): void
    {
        $pending = $this->pending;
        $this->pending = [];
        $this->scheduled = false;

        foreach ($pending as $error) {
            try {
                $this->client->error($error);
            } catch (Throwable) {
                // ignored: the next occurrence tries again after 10 minutes
            }
        }
    }

    private function schedule(): void
    {
        if ($this->scheduled) {
            return;
        }
        $this->scheduled = true;
        app()->terminating(fn () => $this->flush());
    }

    private function ignored(Throwable $e): bool
    {
        if ($e instanceof HttpExceptionInterface) {
            return $e->getStatusCode() < 500;
        }
        foreach ([ValidationException::class, AuthenticationException::class, AuthorizationException::class,
            ModelNotFoundException::class, TokenMismatchException::class] as $class) {
            if ($e instanceof $class) {
                return true;
            }
        }

        // errors of the package's own routes are the package's business, not the site's
        $route = app()->bound('request') ? request()->route()?->getName() : null;

        return is_string($route) && str_starts_with($route, 'mixality-reporter.');
    }

    private function message(string $message): string
    {
        // long numbers may be card, account or phone numbers
        $message = (string) preg_replace('/\d{7,}/', '…', $message);

        return mb_substr(trim($message), 0, self::MESSAGE_MAX);
    }

    private function relativeFile(string $file): string
    {
        $base = rtrim(base_path(), '/').'/';
        if (str_starts_with($file, $base)) {
            return substr($file, strlen($base));
        }

        // outside the site (e.g. a package during tests): the last three parts are enough to find it
        return implode('/', array_slice(explode('/', str_replace('\\', '/', $file)), -3));
    }

    private function url(): ?string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        try {
            return mb_substr(request()->url(), 0, 300);
        } catch (Throwable) {
            return null;
        }
    }
}
