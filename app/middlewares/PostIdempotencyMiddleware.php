<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class PostIdempotencyMiddleware
{
    private const RESULTS_KEY = '_post_request_results';
    private const PENDING_KEY = '_post_request_pending';
    private const MAX_RESULTS = 64;

    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): ?bool
    {
        $request = $this->app->request();
        if ($request->method !== 'POST') {
            return null;
        }

        $requestId = $request->data['_request_id'] ?? null;
        if (!is_string($requestId) || !preg_match('/\A[a-f0-9-]{36}\z/i', $requestId)) {
            return null;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $fingerprint = $this->fingerprint();
        $previous = $_SESSION[self::RESULTS_KEY][$requestId] ?? null;
        if (is_array($previous)) {
            $matches = hash_equals((string) ($previous['fingerprint'] ?? ''), $fingerprint);
            $response = $this->app->response()
                ->status(409)
                ->header('X-Idempotency-Replay', $matches ? 'completed' : 'conflict')
                ->header('Cache-Control', 'no-store');

            if ($matches && $this->isLocalPath($previous['location'] ?? null)) {
                $response->header('X-Idempotency-Location', $previous['location']);
            }

            $response->write($matches
                ? 'This request has already been processed.'
                : 'This request identifier was already used with different form data.');

            return false;
        }

        $_SESSION[self::PENDING_KEY] = [
            'request_id' => $requestId,
            'fingerprint' => $fingerprint,
        ];

        return null;
    }

    public function after(array $params): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $pending = $_SESSION[self::PENDING_KEY] ?? null;
        if (!is_array($pending)) {
            return;
        }

        $requestId = $pending['request_id'] ?? null;
        $fingerprint = $pending['fingerprint'] ?? null;
        if (!is_string($requestId) || !is_string($fingerprint)) {
            unset($_SESSION[self::PENDING_KEY]);
            return;
        }

        $location = $this->app->response()->getHeader('Location');
        if (!$this->isLocalPath($location)) {
            $location = $this->fallbackLocation();
        }

        $results = $_SESSION[self::RESULTS_KEY] ?? [];
        $results[$requestId] = [
            'fingerprint' => $fingerprint,
            'location' => $location,
        ];
        while (count($results) > self::MAX_RESULTS) {
            array_shift($results);
        }

        $_SESSION[self::RESULTS_KEY] = $results;
        unset($_SESSION[self::PENDING_KEY]);
    }

    private function fingerprint(): string
    {
        $data = $this->app->request()->data;
        unset($data['_request_id']);

        return hash('sha256', ($_SERVER['REQUEST_URI'] ?? '/') . "\n" . serialize($data));
    }

    private function isLocalPath($path): bool
    {
        return is_string($path) && preg_match('#\A/(?!/)#', $path) === 1;
    }

    private function fallbackLocation(): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? null;
        if (!is_string($referer) || $referer === '') {
            return '/';
        }

        $parts = parse_url($referer);
        $host = $_SERVER['HTTP_HOST'] ?? null;
        $requestHost = is_string($host) ? parse_url('http://' . $host) : false;
        if (!is_array($parts) || !is_array($requestHost)) {
            return '/';
        }
        if (
            isset($parts['host']) &&
            (
                strcasecmp($parts['host'], $requestHost['host'] ?? '') !== 0 ||
                ($parts['port'] ?? null) !== ($requestHost['port'] ?? null)
            )
        ) {
            return '/';
        }

        $location = $parts['path'] ?? '/';
        if (isset($parts['query'])) {
            $location .= '?' . $parts['query'];
        }

        return $this->isLocalPath($location) ? $location : '/';
    }
}
