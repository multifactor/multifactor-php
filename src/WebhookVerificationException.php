<?php

declare(strict_types=1);

namespace Multifactor;

/** A delivery that is not ours, or not now: errorCode is too_old, mismatch, or malformed. */
final class WebhookVerificationException extends \RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
