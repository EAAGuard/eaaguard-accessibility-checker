<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Connection;

/** A connection somebody has started: what proves on the way back that it is the same one. */
final class PendingConnection
{
    public function __construct(
        public readonly string $program,
        public readonly string $state,
        public readonly string $verifier,
    ) {
    }

    /** With 256 random bits each. */
    public static function start(string $program): self
    {
        return new self($program, self::encode(random_bytes(32)), self::encode(random_bytes(32)));
    }

    /** PKCE S256 (RFC 7636): only the hash travels through the browser. */
    public function challenge(): string
    {
        return self::encode(hash('sha256', $this->verifier, true));
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '='); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- base64url as RFC 7636 asks for
    }
}
