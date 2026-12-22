<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `accounts`. */
class AccountsResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * List accounts
     *
     * The app's connected accounts whose share has not ended, newest first. Keep each account's id beside your own user: it is the only way to know whose an account is.
     *
     * @return Page Pages of Account
     */
    public function list(?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/accounts', query: ['limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Get an account
     *
     * One account: its service, its masked sign-in name, its access, its end, and whether it is working, needs repair, is archived, has ended, or was stopped.
     *
     * @return array Account
     */
    public function get(string $accountId)
    {
        return $this->api->request('GET', '/v1/accounts/' . ApiClient::segment($accountId));
    }

    /**
     * Update an account
     *
     * Lower the app's access, or bring the share's end forward. Every running session above the new level, or past the new end, ends at once. More access is a `change` portal.
     *
     * @param array $body UpdateAccount, keyed as the API names its fields
     * @return array Account
     */
    public function update(string $accountId, array $body)
    {
        return $this->api->request('PATCH', '/v1/accounts/' . ApiClient::segment($accountId), body: $body);
    }

    /**
     * Disconnect an account
     *
     * Stop sharing: the app can no longer use the account, and its running sessions end.
     *
     * @return array Account
     */
    public function disconnect(string $accountId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/accounts/' . ApiClient::segment($accountId) . '/disconnect', idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Get the app's secret, locked to this key
     *
     * Every version of the app's secret, each locked to the calling key's kept half, and the current version. The SDK reads it to open accounts and to make portals and sessions; you never call it yourself.
     *
     * @return array SecretLocks
     */
    public function secretLocks()
    {
        return $this->api->request('GET', '/v1/secret_locks');
    }
}
