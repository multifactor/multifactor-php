<?php

declare(strict_types=1);

namespace Multifactor;

/** Someone else opened the session first: the SDK ended it. */
final class SessionClaimedException extends \RuntimeException
{
    public function __construct(public readonly string $sessionId, public readonly string $ip, public readonly string $browser)
    {
        parent::__construct("Session {$sessionId} was already claimed by {$browser} at {$ip}, so the SDK ended it. Start a new session.");
    }
}
