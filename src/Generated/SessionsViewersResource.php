<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `sessions.viewers`. */
class SessionsViewersResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * End every view of a session
     *
     * Every open view of the session ends within 15 minutes.
     *
     * @return array ViewerEnded
     */
    public function end(string $sessionId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/sessions/' . ApiClient::segment($sessionId) . '/viewers/end', idempotent: true, idempotencyKey: $idempotencyKey);
    }
}
