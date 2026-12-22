<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `portals`. */
class PortalsResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * Create a portal
     *
     * Ask one person to share an account with the app (`connect`), to repair one (`repair`), or to give one more access (`change`). It names no person: the window asks who they are. The SDK derives the portal's two halves from the app's secret and sends `n`, the API's half, and `secret_version`. A level a service does not have is refused, never turned into Full access. At the plan's number of connected accounts, a `connect` portal is refused before the window opens.
     *
     * @param array $body CreatePortal, keyed as the API names its fields
     * @return array Portal
     */
    public function create(array $body, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/portals', body: $body, idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Get a portal
     *
     * A portal and where it is: open, completed with its new account, abandoned, cancelled, or ended.
     *
     * @return array Portal
     */
    public function get(string $portalId)
    {
        return $this->api->request('GET', '/v1/portals/' . ApiClient::segment($portalId));
    }

    /**
     * Cancel a portal
     *
     * End an open portal. Nothing it would have shared is shared.
     *
     * @return array Portal
     */
    public function cancel(string $portalId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/portals/' . ApiClient::segment($portalId) . '/cancel', idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Confirm a portal
     *
     * For a `phone` or `page` portal: the share takes effect only when the app's server confirms it, with the receipt the window added to the return link and, for `phone`, the one-time value the phone app kept. Both go in the body, never in an address. A share not confirmed within 10 minutes is undone.
     *
     * @param array $body ConfirmPortal, keyed as the API names its fields
     * @return array Portal
     */
    public function confirm(string $portalId, array $body, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/portals/' . ApiClient::segment($portalId) . '/confirm', body: $body, idempotent: true, idempotencyKey: $idempotencyKey);
    }
}
