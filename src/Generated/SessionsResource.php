<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `sessions`. */
class SessionsResource
{
    public readonly SessionsViewerTokensResource $viewerTokens;
    public readonly SessionsViewersResource $viewers;

    public function __construct(protected readonly ApiClient $api)
    {
        $this->viewerTokens = new SessionsViewerTokensResource($api);
        $this->viewers = new SessionsViewersResource($api);
    }

    /**
     * List sessions
     *
     * The app's sessions, newest first, kept for 30 days after they end. Narrow it to one account or one status.
     *
     * @return Page Pages of Session
     */
    public function list(?string $account = null, ?string $status = null, ?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/sessions', query: ['account' => $account, 'status' => $status, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Start a session
     *
     * Start one visit by the app's agent to one account. The SDK makes the session's address and key itself, proves the start with the share's keyed code, and sends the current secret's start token; our API never sees the session's key. One hour unless asked, 24 hours at most, and never past the share's end. An account can have several sessions at a time, and each counts by itself toward the plan. One at a time is best: they share one sign-in, and some sites sign out an account that two browsers use at once.
     *
     * @param array $body StartSession, keyed as the API names its fields
     * @return array Session
     */
    public function start(array $body, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/sessions', body: $body, idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Get a session
     *
     * One session: its state, its times, its two counts, and why it ended.
     *
     * @return array Session
     */
    public function get(string $sessionId)
    {
        return $this->api->request('GET', '/v1/sessions/' . ApiClient::segment($sessionId));
    }

    /**
     * End a session
     *
     * End a session at once. Only this session ends: the account's others go on. Never refused by a limit, so an app at its cap can always free a place.
     *
     * @return array Session
     */
    public function end(string $sessionId, ?string $idempotencyKey = null)
    {
        return $this->api->request('POST', '/v1/sessions/' . ApiClient::segment($sessionId) . '/end', idempotent: true, idempotencyKey: $idempotencyKey);
    }

    /**
     * Read a session's log
     *
     * One line for each thing the agent did, allowed or blocked and why, with the requests behind it. Read on from any line with `after`, while the session runs. Kept for 30 days.
     *
     * @return Page Pages of LogLine
     */
    public function log(string $sessionId, ?int $after = null, ?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/sessions/' . ApiClient::segment($sessionId) . '/log', query: ['after' => $after, 'limit' => $limit, 'cursor' => $cursor]);
    }
}
