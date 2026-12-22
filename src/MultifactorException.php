<?php

declare(strict_types=1);

namespace Multifactor;

/**
 * An answer from the API that is not a success: the API's code, its sentence, and the code's
 * entry on the errors page. 402 and 429 add which limit, the count now, what is
 * allowed, and when it starts again; 429 also gives Retry-After.
 */
class MultifactorException extends \RuntimeException
{
    public readonly string $errorCode;
    public readonly string $apiMessage;
    public readonly string $docsUrl;
    public readonly ?string $limit;
    public readonly ?int $used;
    public readonly ?int $allowed;
    public readonly ?string $resetsAt;

    /** @param array<string, mixed> $body the whole `error` object the API answered */
    public function __construct(public readonly int $status, public readonly array $body, public readonly ?float $retryAfter = null)
    {
        $this->errorCode = (string) $body['code'];
        $this->apiMessage = (string) $body['message'];
        $this->docsUrl = (string) $body['docs_url'];
        $this->limit = isset($body['limit']) ? (string) $body['limit'] : null;
        $this->used = isset($body['used']) ? (int) $body['used'] : null;
        $this->allowed = isset($body['allowed']) ? (int) $body['allowed'] : null;
        $this->resetsAt = isset($body['resets_at']) ? (string) $body['resets_at'] : null;
        parent::__construct("{$this->apiMessage} ({$this->errorCode}: {$this->docsUrl})", $status);
    }
}
