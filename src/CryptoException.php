<?php

declare(strict_types=1);

namespace Multifactor;

/** Why a step refused: malformed, unknown_method, wrong_key, key_sent_whole, mismatch, secret_replaced or too_old. */
final class CryptoException extends \RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
