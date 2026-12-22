<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `events`. */
class EventsResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * List events
     *
     * The app's events of the last 30 days, newest first.
     *
     * @return Page Pages of Event
     */
    public function list(?string $type = null, ?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/events', query: ['type' => $type, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Get an event
     *
     * One event of the last 30 days.
     *
     * @return array Event
     */
    public function get(string $eventId)
    {
        return $this->api->request('GET', '/v1/events/' . ApiClient::segment($eventId));
    }

    /**
     * Send an event again
     *
     * Send an event of the last 30 days to one endpoint again. It keeps its id.
     *
     * @param array $body SendEvent, keyed as the API names its fields
     * @return array WebhookDelivery
     */
    public function send(string $eventId, array $body, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/events/' . ApiClient::segment($eventId) . '/send', body: $body, idempotent: true, idempotencyKey: $idempotencyKey);
    }
}
