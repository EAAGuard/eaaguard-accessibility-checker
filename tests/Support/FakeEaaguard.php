<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests\Support;

/** Answers instead of the server, and remembers what it was asked. No test reaches the network. */
final class FakeEaaguard
{
    public const API = 'https://eaaguard.com/api/v1';
    public const KEY = 'eaaw_test';
    public const WEBSITE = '7b0c1a52-3f0e-4d53-9d0a-5a1f6f3b2c11';
    public const SCAN = '1d7f3c0a-9b1e-4a39-8c56-0f4be0c9a001';
    public const TOKEN = 'a3f1c2d4e5b6978877665544332211000f1e2d3c4b5a69788796a5b4c3d2e1f0';

    /** @var list<array{call: string, args: array<string, mixed>}> */
    public array $requests = [];
    /** @var array<string, list<array{int, mixed}|\WP_Error>> the last answer of a list is given again */
    private array $answers = [];

    public function listen(): void
    {
        add_filter('pre_http_request', $this->answer(...), 10, 3);
    }

    public function on(string $call, int $status, mixed $body): self
    {
        $this->answers[$call][] = [$status, $body];
        return $this;
    }

    public function data(string $call, mixed $data): self
    {
        return $this->on($call, 200, ['success' => true, 'message' => 'OK', 'data' => $data]);
    }

    /** @param array<string, mixed> $errors */
    public function refuse(string $call, int $status, array $errors = []): self
    {
        return $this->on($call, $status, ['success' => false, 'message' => 'No', 'errors' => $errors]);
    }

    public function isDown(string $call): self
    {
        $this->answers[$call][] = new \WP_Error('http_request_failed', 'cURL error 28: timed out');
        return $this;
    }

    /** @return list<string> */
    public function calls(): array
    {
        return array_column($this->requests, 'call');
    }

    /** @return array<string, mixed> the body of the only request with this call */
    public function bodyOf(string $call): array
    {
        $found = array_values(array_filter($this->requests, static fn (array $request): bool => $request['call'] === $call));
        return json_decode($found[0]['args']['body'], true, 512, JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $args */
    private function answer(mixed $before, array $args, string $url): mixed
    {
        if (!str_starts_with($url, self::API)) {
            return new \WP_Error('test', "The plugin asks a foreign address: {$url}");
        }
        $call = $args['method'] . ' ' . substr($url, strlen(self::API));
        $this->requests[] = ['call' => $call, 'args' => $args];
        if (!isset($this->answers[$call])) {
            throw new \LogicException("The test has no answer for {$call}");
        }
        $answer = count($this->answers[$call]) > 1 ? array_shift($this->answers[$call]) : $this->answers[$call][0];
        if ($answer instanceof \WP_Error) {
            return $answer;
        }
        [$status, $body] = $answer;
        return ['headers' => [], 'body' => is_string($body) ? $body : wp_json_encode($body), 'response' => ['code' => $status, 'message' => ''], 'cookies' => [], 'filename' => null];
    }

    /** @param array<string, mixed> $website @param array<string, mixed> $more @return array<string, mixed> */
    public static function overview(array $website = [], array $more = []): array
    {
        return $more + [
            'website' => $website + [
                'uuid' => self::WEBSITE,
                'name' => 'My <shop>',
                'url' => 'http://shop.example',
                'is_paused' => 0,
                'verified_at' => '2026-12-01 10:00:00',
                'scan_job' => null,
                'schedule' => ['cadence_seconds' => 604800, 'started' => true, 'next_scan_at' => '2027-01-05 04:00:00'],
            ],
            'plan' => ['name' => 'Starter', 'has_higher_plan' => true, 'own_scans' => ['used' => 1, 'limit' => 4]],
            'latest_scan' => self::scan(),
            'statement_languages' => [],
        ];
    }

    /** @param array<string, mixed> $more @return array<string, mixed> */
    public static function scan(array $more = []): array
    {
        return $more + [
            'uuid' => self::SCAN,
            'finished_at' => '2026-12-29 04:10:00',
            'pages_scanned' => 30,
            'pages_failed' => 0,
            'critical_count' => 3,
            'serious_count' => 9,
            'moderate_count' => 5,
            'minor_count' => 2,
            'report_locale' => 'de',
        ];
    }

    /** @param array<string, mixed> $more @return array<string, mixed> */
    public static function problem(array $more = []): array
    {
        return $more + [
            'problem_id' => 'abc123',
            'severity' => 'critical',
            'what_is_wrong' => 'Bilder haben <keine> Beschreibung',
            'explanation' => 'https://dequeuniversity.com/rules/axe/4.11/image-alt',
            'places' => 12,
            'pages' => 4,
            'state' => 'open',
            'cause' => 'img.product',
        ];
    }

    /** @param array<string, mixed> $more @return array<string, mixed> */
    public static function place(array $more = []): array
    {
        return $more + ['page' => 'http://shop.example/shoes/', 'selector' => '#main > img', 'html' => '<img src="x.jpg" onerror="alert(1)">', 'what_to_change' => 'Fix <this>', 'view' => 'both'];
    }
}
