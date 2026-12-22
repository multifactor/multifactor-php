<?php

declare(strict_types=1);

namespace Multifactor;

use Multifactor\Generated\AccountsResource;
use Multifactor\Generated\MultifactorBase;
use Multifactor\Generated\PortalsResource;
use Multifactor\Generated\SessionsResource;

/**
 * The SDK's one client. It has every call of the API (MultifactorBase, made from the document),
 * and makes by itself what only the API key's kept half can: a portal's two halves, and a
 * session's link, keyed code, and start token. An app never needs the command to do any of it.
 * `new Multifactor()` reads MULTIFACTOR_API_KEY, and calls
 * https://api.multifactor.com/v1 or MULTIFACTOR_API_URL.
 */
class Multifactor extends MultifactorBase
{
    private ?AppSecrets $secrets = null;

    /** @param array{handler?: callable, timeout?: float} $guzzle options for Guzzle's client */
    public function __construct(?string $apiKey = null, ?string $baseUrl = null, int $maxRetries = 2, float $timeout = 60.0, array $guzzle = [])
    {
        parent::__construct(new ApiClient($apiKey, $baseUrl, $maxRetries, $timeout, $guzzle));
    }

    /** Portals and sessions are the SDK's own: they make their halves and links themselves. */
    protected function resource(string $class): object
    {
        $this->secrets ??= new AppSecrets($this->api, new AccountsResource($this->api));
        return match ($class) {
            PortalsResource::class => new Portals($this->api, $this->secrets),
            SessionsResource::class => new Sessions($this->api, $this->secrets, new AccountsResource($this->api)),
            default => parent::resource($class),
        };
    }
}
