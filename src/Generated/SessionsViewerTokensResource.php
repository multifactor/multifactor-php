<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `sessions.viewerTokens`. */
class SessionsViewerTokensResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * Create a viewer token
     *
     * A token for one view of this session: its live view while it runs, or its replay for 14 days after. Spent on its first use, within 5 minutes. Who may watch is your call.
     *
     * @return array ViewerToken
     */
    public function create(string $sessionId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/sessions/' . ApiClient::segment($sessionId) . '/viewer_tokens', idempotent: true, idempotencyKey: $idempotencyKey);
    }
}
