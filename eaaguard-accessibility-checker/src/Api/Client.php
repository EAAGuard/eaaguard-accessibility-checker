<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Api;

/** One request to EAAGuard: a fixed address, no redirects, a limit for the time and for the size of the answer. */
final class Client
{
    private const TIMEOUT_SECONDS = 10;
    private const MAX_BYTES = 1024 * 1024;

    public function __construct(
        private readonly Addresses $addresses,
        private readonly string $version,
    ) {
    }

    /**
     * @param ?string $key of the connection, null for what needs none
     * @param ?array<string, mixed> $body sent as JSON
     * @return array<string, mixed> the answer as it came
     * @throws ApiException
     */
    public function send(string $method, string $path, ?string $key, ?array $body = null): array
    {
        $headers = ['Accept' => 'application/json'];
        if ($key !== null) {
            $headers['Authorization'] = "Bearer {$key}";
        }
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }
        $answer = wp_remote_request($this->addresses->api($path), [
            'method' => $method,
            'headers' => $headers,
            'body' => $body === null ? null : (string) wp_json_encode($body),
            'timeout' => self::TIMEOUT_SECONDS,
            'redirection' => 0,
            'limit_response_size' => self::MAX_BYTES,
            // The usual one of WordPress names the address of the website.
            'user-agent' => "EAAGuard-WordPress/{$this->version}",
        ]);
        if (is_wp_error($answer)) {
            throw ApiFailure::Unreachable->exception();
        }
        $status = (int) wp_remote_retrieve_response_code($answer);
        $data = json_decode(wp_remote_retrieve_body($answer), true);
        if ($status < 200 || $status >= 300) {
            $errors = is_array($data) && is_array($data['errors'] ?? null) ? $data['errors'] : [];
            $failure = ApiFailure::of($status, $errors);
            throw $failure->exception();
        }
        if (!is_array($data)) {
            throw ApiFailure::BadAnswer->exception();
        }
        return $data;
    }
}
