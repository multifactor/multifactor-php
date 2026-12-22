<?php

declare(strict_types=1);

namespace Multifactor;

use Multifactor\Generated\SessionsResource;

/**
 * A started session: the session as the API answered it (read it like an array, as
 * every answer), and its key, which is not in its JSON, so a log of the session holds no key. The
 * cookie a browser tool sets before it opens the address, the one header a tool that keeps no
 * cookies sends, and the key a tool that can only open an address and type types on the session's
 * own key page. The address alone opens nothing. PHP has no official Playwright, so there is
 * no attach here.
 *
 * @implements \ArrayAccess<string, mixed>
 */
final class StartedSession implements \ArrayAccess, \JsonSerializable
{
    /** Parallax's key cookie: `__Host-`, so Secure, Path=/, and no Domain; HttpOnly; SameSite=Lax. */
    public const COOKIE = '__Host-plx-session-sync-key';

    /** The header a tool that keeps no cookies sends. */
    public const HEADER = 'x-multifactor-session-key';

    /** @param array<string, mixed> $session */
    public function __construct(private array $session, private readonly string $key, private readonly SessionsResource $sessions)
    {
    }

    /** The session's key, 64 hex: the cookie's value, the header's, and what a tool types. Our API never saw it. */
    public function key(): string
    {
        return $this->key;
    }

    public function id(): string
    {
        return (string) $this->session['id'];
    }

    public function address(): string
    {
        return (string) $this->session['address'];
    }

    /** The session's own host, from the address our API answered: never a fixed domain. */
    public function host(): string
    {
        $parts = parse_url($this->address());
        return ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /** @return array{name: string, value: string, host: string, path: string, secure: bool, http_only: bool, same_site: string} */
    public function cookie(): array
    {
        return ['name' => self::COOKIE, 'value' => $this->key, 'host' => $this->host(), 'path' => '/', 'secure' => true, 'http_only' => true, 'same_site' => 'Lax'];
    }

    /** @return array<string, string> the one header a tool that keeps no cookies sends; it opens only a "header" session */
    public function header(): array
    {
        return [self::HEADER => $this->key];
    }

    /** @return array<string, mixed> End the session now (ended_by_app). */
    public function end(): array
    {
        return $this->session = $this->sessions->end($this->id());
    }

    /** @return array<string, mixed> the session as the API has it now */
    public function refresh(): array
    {
        return $this->sessions->get($this->id());
    }

    /** Ends the session and throws SessionClaimedException when the API says someone claimed it. */
    public function endIfClaimed(): void
    {
        $now = $this->refresh();
        $claimed = $now['claimed_by'] ?? null;
        if ($claimed === null) {
            return;
        }
        if (($now['status'] ?? null) !== 'ended') {
            $this->end();
        }
        throw new SessionClaimedException($this->id(), (string) $claimed['ip'], (string) $claimed['browser']);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->session[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->session[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('A session is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('A session is read-only.');
    }

    /** @return array<string, mixed> the session as the API answered it, without its key */
    public function jsonSerialize(): array
    {
        return $this->session;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return $this->session;
    }
}
