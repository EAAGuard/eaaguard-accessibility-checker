<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Connection;

use EAAGuard\AccessibilityChecker\Api\Addresses;
use EAAGuard\AccessibilityChecker\Api\ApiException;
use EAAGuard\AccessibilityChecker\Api\ApiFailure;
use EAAGuard\AccessibilityChecker\Api\Client;

/** The way to a key and its end: OAuth with PKCE, as a program without a secret. */
final class Connector
{
    private const SCOPE = 'website';

    public function __construct(
        private readonly Client $client,
        private readonly Addresses $addresses,
        private readonly PendingConnections $pending,
        private readonly ConnectionStore $store,
    ) {
    }

    /**
     * @param string $return where EAAGuard sends the browser back to
     * @return string the page on which the owner of the account decides
     * @throws ApiException
     */
    public function start(int $user, Website $website, string $return): string
    {
        $answer = $this->client->send('POST', '/oauth/register', null, ['client_name' => 'EAAGuard for WordPress', 'redirect_uris' => [$return]]);
        $pending = PendingConnection::start($this->text($answer, 'client_id'));
        $this->pending->keep($user, $pending);
        return $this->addresses->page('/app/connect/') . '?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $pending->program,
            'redirect_uri' => $return,
            'scope' => self::SCOPE,
            'state' => $pending->state,
            'code_challenge' => $pending->challenge(),
            'code_challenge_method' => 'S256',
            'resource' => $this->addresses->websiteAccess(),
            'website' => $website->address,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return bool false when this person has not started this connection, or too long ago
     * @throws ApiException
     */
    public function finish(int $user, Website $website, string $return, string $code, string $state): bool
    {
        $pending = $this->pending->take($user, $state);
        if ($pending === null) {
            return false;
        }
        $answer = $this->client->send('POST', '/oauth/token', null, [
            'grant_type' => 'authorization_code',
            'client_id' => $pending->program,
            'code' => $code,
            'redirect_uri' => $return,
            'code_verifier' => $pending->verifier,
            'resource' => $this->addresses->websiteAccess(),
        ]);
        $key = $this->text($answer, 'access_token');
        $this->end($website);
        $this->store->save(new Connection($key, $website->address));
        return true;
    }

    /**
     * Forgets the key here and ends it at EAAGuard. The key a copy has brought along belongs to the original and stays valid.
     *
     * @return bool false when EAAGuard could not be told: then the access has to be ended in the account
     */
    public function end(Website $website): bool
    {
        $connection = $this->store->read();
        $this->store->delete();
        if ($connection === null || !$website->isAt($connection->address)) {
            return true;
        }
        try {
            $this->client->send('POST', '/oauth/revoke', null, ['token' => $connection->key]);
        } catch (ApiException) {
            return false;
        }
        return true;
    }

    /** @param array<string, mixed> $answer */
    private function text(array $answer, string $field): string
    {
        $value = $answer[$field] ?? null;
        return is_string($value) && $value !== '' ? $value : throw ApiFailure::BadAnswer->exception();
    }
}
