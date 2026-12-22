<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `webhookEndpoints`. */
class WebhookEndpointsResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * List webhook endpoints
     *
     * The app's endpoints, up to five.
     *
     * @return Page Pages of WebhookEndpoint
     */
    public function list(?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/webhook_endpoints', query: ['limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Add a webhook endpoint
     *
     * Add an endpoint: an `https` address that is not a private network's, and its choice of events (all eleven by default). It answers the endpoint's new secret once.
     *
     * @param array $body CreateWebhookEndpoint, keyed as the API names its fields
     * @return array WebhookEndpointWithSecret
     */
    public function create(array $body, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/webhook_endpoints', body: $body, idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Get a webhook endpoint
     *
     * One endpoint, and whether it is failing.
     *
     * @return array WebhookEndpoint
     */
    public function get(string $endpointId)
    {
        return $this->api->request('GET', '/v1/webhook_endpoints/' . ApiClient::segment($endpointId));
    }

    /**
     * Update a webhook endpoint
     *
     * Change its address or its events, or turn a switched-off endpoint on again. A change takes effect at once.
     *
     * @param array $body UpdateWebhookEndpoint, keyed as the API names its fields
     * @return array WebhookEndpoint
     */
    public function update(string $endpointId, array $body)
    {
        return $this->api->request('PATCH', '/v1/webhook_endpoints/' . ApiClient::segment($endpointId), body: $body);
    }

    /**
     * Remove a webhook endpoint
     *
     * Nothing more is sent to it.
     *
     * @return array Deleted
     */
    public function delete(string $endpointId)
    {
        return $this->api->request('DELETE', '/v1/webhook_endpoints/' . ApiClient::segment($endpointId));
    }

    /**
     * Roll a webhook endpoint's secret
     *
     * Make a new secret, answered once. The old one keeps working for 24 hours: until then each delivery carries two signatures, the new one first.
     *
     * @return array WebhookEndpointWithSecret
     */
    public function rollSecret(string $endpointId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/webhook_endpoints/' . ApiClient::segment($endpointId) . '/roll_secret', idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Get a webhook endpoint's secret
     *
     * The endpoint's current secret, to check each delivery's signature.
     *
     * @return array WebhookEndpointSecret
     */
    public function getSecret(string $endpointId)
    {
        return $this->api->request('GET', '/v1/webhook_endpoints/' . ApiClient::segment($endpointId) . '/secret');
    }

    /**
     * Send a test event
     *
     * Send a `test` event to this endpoint only, whatever events it chose.
     *
     * @return array WebhookDelivery
     */
    public function test(string $endpointId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/webhook_endpoints/' . ApiClient::segment($endpointId) . '/test', idempotent: true, idempotencyKey: $idempotencyKey);
    }
}
