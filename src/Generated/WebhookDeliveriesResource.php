<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `webhookDeliveries`. */
class WebhookDeliveriesResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * List deliveries
     *
     * Where events went, what came back, and their tries, newest first.
     *
     * @return Page Pages of WebhookDelivery
     */
    public function list(?string $endpoint = null, ?string $event = null, ?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/webhook_deliveries', query: ['endpoint' => $endpoint, 'event' => $event, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Get a delivery
     *
     * One delivery: where it went, what we sent, what came back, and its tries.
     *
     * @return array WebhookDelivery
     */
    public function get(string $deliveryId)
    {
        return $this->api->request('GET', '/v1/webhook_deliveries/' . ApiClient::segment($deliveryId));
    }
}
