<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;

/** Every call of the API, by resource. `Multifactor\Multifactor` adds what the SDK does by itself. */
class MultifactorBase
{
    /** The one version of all eight SDKs (sdks/VERSION). */
    public const VERSION = '1.0.2';

    public readonly ServicesResource $services;
    public readonly PortalsResource $portals;
    public readonly AccountsResource $accounts;
    public readonly SessionsResource $sessions;
    public readonly WebhookEndpointsResource $webhookEndpoints;
    public readonly WebhookDeliveriesResource $webhookDeliveries;
    public readonly EventsResource $events;
    public readonly UsageResource $usage;

    public function __construct(public readonly ApiClient $api)
    {
        $this->services = $this->resource(ServicesResource::class);
        $this->portals = $this->resource(PortalsResource::class);
        $this->accounts = $this->resource(AccountsResource::class);
        $this->sessions = $this->resource(SessionsResource::class);
        $this->webhookEndpoints = $this->resource(WebhookEndpointsResource::class);
        $this->webhookDeliveries = $this->resource(WebhookDeliveriesResource::class);
        $this->events = $this->resource(EventsResource::class);
        $this->usage = $this->resource(UsageResource::class);
    }

    /**
     * The object for one resource: Multifactor\Multifactor gives its own for portals and sessions.
     *
     * @param class-string $class
     */
    protected function resource(string $class): object
    {
        return new $class($this->api);
    }
}
