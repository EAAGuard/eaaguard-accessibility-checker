<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Api;

/** What the key of a connection opens: this one website, nothing else of the account. */
final class WebsiteAccess
{
    private const ROOT = '/website-access';

    public function __construct(
        private readonly Client $client,
    ) {
    }

    /** @return array<string, mixed> */
    public function overview(string $key): array
    {
        return $this->data('GET', '', $key, ['website', 'plan', 'statement_languages']);
    }

    /** @return array<string, mixed> */
    public function problems(string $key, int $offset): array
    {
        return $this->data('GET', "/problems?offset={$offset}", $key, ['problems']);
    }

    /** @return array<string, mixed> */
    public function problem(string $key, string $id, int $offset): array
    {
        return $this->data('GET', '/problems/' . rawurlencode($id) . "?offset={$offset}", $key, ['scan', 'problem', 'places']);
    }

    public function startScan(string $key): void
    {
        $this->client->send('POST', self::ROOT . '/scans', $key);
    }

    /** @return array<string, mixed> */
    public function confirmation(string $key): array
    {
        return $this->data('GET', '/confirmation', $key, []);
    }

    public function confirm(string $key): void
    {
        $this->client->send('POST', self::ROOT . '/confirmation', $key);
    }

    /** @return string the draft as HTML */
    public function statement(string $key, string $language): string
    {
        $html = $this->data('GET', '/statements/' . rawurlencode($language), $key, [])['content_html'] ?? null;
        return is_string($html) ? $html : throw ApiFailure::BadAnswer->exception();
    }

    /**
     * @param list<string> $lists fields the screens go through: an answer without one of them is none of EAAGuard
     * @return array<string, mixed>
     */
    private function data(string $method, string $path, string $key, array $lists): array
    {
        $data = $this->client->send($method, self::ROOT . $path, $key)['data'] ?? null;
        if (!is_array($data)) {
            throw ApiFailure::BadAnswer->exception();
        }
        foreach ($lists as $list) {
            if (!is_array($data[$list] ?? null)) {
                throw ApiFailure::BadAnswer->exception();
            }
        }
        return $data;
    }
}
