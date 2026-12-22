<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

/** Every call of the API, and how to make it through its generated method. */
final class Calls
{
    /** @return list<array{operation_id: string, http_method: string, route: string, path_params: list<string>, invoke: \Closure}> */
    public static function all(): array
    {
        return [
            ['operation_id' => 'services.list', 'http_method' => 'GET', 'route' => '/v1/services', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->services->list()],
            ['operation_id' => 'services.get', 'http_method' => 'GET', 'route' => '/v1/services/{service_id}', 'path_params' => ['service_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->services->get($ids['service_id'])],
            ['operation_id' => 'portals.create', 'http_method' => 'POST', 'route' => '/v1/portals', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->portals->create([])],
            ['operation_id' => 'portals.get', 'http_method' => 'GET', 'route' => '/v1/portals/{portal_id}', 'path_params' => ['portal_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->portals->get($ids['portal_id'])],
            ['operation_id' => 'portals.cancel', 'http_method' => 'POST', 'route' => '/v1/portals/{portal_id}/cancel', 'path_params' => ['portal_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->portals->cancel($ids['portal_id'])],
            ['operation_id' => 'portals.confirm', 'http_method' => 'POST', 'route' => '/v1/portals/{portal_id}/confirm', 'path_params' => ['portal_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->portals->confirm($ids['portal_id'], [])],
            ['operation_id' => 'accounts.list', 'http_method' => 'GET', 'route' => '/v1/accounts', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->accounts->list()],
            ['operation_id' => 'accounts.get', 'http_method' => 'GET', 'route' => '/v1/accounts/{account_id}', 'path_params' => ['account_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->accounts->get($ids['account_id'])],
            ['operation_id' => 'accounts.update', 'http_method' => 'PATCH', 'route' => '/v1/accounts/{account_id}', 'path_params' => ['account_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->accounts->update($ids['account_id'], [])],
            ['operation_id' => 'accounts.disconnect', 'http_method' => 'POST', 'route' => '/v1/accounts/{account_id}/disconnect', 'path_params' => ['account_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->accounts->disconnect($ids['account_id'])],
            ['operation_id' => 'accounts.secretLocks', 'http_method' => 'GET', 'route' => '/v1/secret_locks', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->accounts->secretLocks()],
            ['operation_id' => 'sessions.list', 'http_method' => 'GET', 'route' => '/v1/sessions', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->list()],
            ['operation_id' => 'sessions.start', 'http_method' => 'POST', 'route' => '/v1/sessions', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->start([])],
            ['operation_id' => 'sessions.get', 'http_method' => 'GET', 'route' => '/v1/sessions/{session_id}', 'path_params' => ['session_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->get($ids['session_id'])],
            ['operation_id' => 'sessions.end', 'http_method' => 'POST', 'route' => '/v1/sessions/{session_id}/end', 'path_params' => ['session_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->end($ids['session_id'])],
            ['operation_id' => 'sessions.log', 'http_method' => 'GET', 'route' => '/v1/sessions/{session_id}/log', 'path_params' => ['session_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->log($ids['session_id'])],
            ['operation_id' => 'sessions.viewerTokens.create', 'http_method' => 'POST', 'route' => '/v1/sessions/{session_id}/viewer_tokens', 'path_params' => ['session_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->viewerTokens->create($ids['session_id'])],
            ['operation_id' => 'sessions.viewers.end', 'http_method' => 'POST', 'route' => '/v1/sessions/{session_id}/viewers/end', 'path_params' => ['session_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->sessions->viewers->end($ids['session_id'])],
            ['operation_id' => 'webhookEndpoints.list', 'http_method' => 'GET', 'route' => '/v1/webhook_endpoints', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->list()],
            ['operation_id' => 'webhookEndpoints.create', 'http_method' => 'POST', 'route' => '/v1/webhook_endpoints', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->create([])],
            ['operation_id' => 'webhookEndpoints.get', 'http_method' => 'GET', 'route' => '/v1/webhook_endpoints/{endpoint_id}', 'path_params' => ['endpoint_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->get($ids['endpoint_id'])],
            ['operation_id' => 'webhookEndpoints.update', 'http_method' => 'PATCH', 'route' => '/v1/webhook_endpoints/{endpoint_id}', 'path_params' => ['endpoint_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->update($ids['endpoint_id'], [])],
            ['operation_id' => 'webhookEndpoints.delete', 'http_method' => 'DELETE', 'route' => '/v1/webhook_endpoints/{endpoint_id}', 'path_params' => ['endpoint_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->delete($ids['endpoint_id'])],
            ['operation_id' => 'webhookEndpoints.rollSecret', 'http_method' => 'POST', 'route' => '/v1/webhook_endpoints/{endpoint_id}/roll_secret', 'path_params' => ['endpoint_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->rollSecret($ids['endpoint_id'])],
            ['operation_id' => 'webhookEndpoints.getSecret', 'http_method' => 'GET', 'route' => '/v1/webhook_endpoints/{endpoint_id}/secret', 'path_params' => ['endpoint_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->getSecret($ids['endpoint_id'])],
            ['operation_id' => 'webhookEndpoints.test', 'http_method' => 'POST', 'route' => '/v1/webhook_endpoints/{endpoint_id}/test', 'path_params' => ['endpoint_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookEndpoints->test($ids['endpoint_id'])],
            ['operation_id' => 'webhookDeliveries.list', 'http_method' => 'GET', 'route' => '/v1/webhook_deliveries', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookDeliveries->list()],
            ['operation_id' => 'webhookDeliveries.get', 'http_method' => 'GET', 'route' => '/v1/webhook_deliveries/{delivery_id}', 'path_params' => ['delivery_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->webhookDeliveries->get($ids['delivery_id'])],
            ['operation_id' => 'events.list', 'http_method' => 'GET', 'route' => '/v1/events', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->events->list()],
            ['operation_id' => 'events.get', 'http_method' => 'GET', 'route' => '/v1/events/{event_id}', 'path_params' => ['event_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->events->get($ids['event_id'])],
            ['operation_id' => 'events.send', 'http_method' => 'POST', 'route' => '/v1/events/{event_id}/send', 'path_params' => ['event_id'], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->events->send($ids['event_id'], [])],
            ['operation_id' => 'usage.get', 'http_method' => 'GET', 'route' => '/v1/usage', 'path_params' => [], 'invoke' => static fn (MultifactorBase $base, array $ids) => $base->usage->get()],
        ];
    }
}
