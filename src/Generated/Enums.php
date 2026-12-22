<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

/** The values each of the document's enums takes. */
final class Enums
{
    /**
     * Every error code, each with its own entry at https://multifactor.com/docs/api/errors#<code>.
     */
    public const ERROR_CODE = ['invalid_request', 'level_not_offered', 'unauthorized', 'key_sent_whole', 'key_revoked', 'secret_replaced', 'app_suspended', 'opener_not_allowed', 'app_cannot_connect', 'not_found', 'account_limit', 'bandwidth_limit', 'account_needs_repair', 'account_archived', 'account_ended', 'portal_ended', 'idempotency_conflict', 'webhook_endpoint_limit', 'no_live_view', 'replay_past_period', 'rate_limited', 'internal_error'];

    /**
     * An access level: Read only, Read and write, Full access, or Custom (the actions in `custom`).
     */
    public const ACCESS = ['read_only', 'read_write', 'full', 'custom'];

    /**
     * A kind of event an endpoint may choose.
     */
    public const EVENT_TYPE = ['account.connected', 'account.access_changed', 'account.needs_repair', 'account.repaired', 'account.disconnected', 'portal.completed', 'portal.abandoned', 'session.started', 'session.ended', 'app.suspended', 'app.unsuspended'];

    public const WEBHOOK_ACCOUNT_DISCONNECTED_REASON = ['disconnected_by_app', 'stopped_by_person', 'expired', 'disconnected_by_multifactor', 'app_deleted', 'account_deleted', 'unconfirmed'];

    public const WEBHOOK_PORTAL_ABANDONED_REASON = ['declined', 'cancelled', 'expired', 'account_limit', 'unconfirmed'];

    public const WEBHOOK_SESSION_ENDED_REASON = ['tab_closed', 'idle', 'ended_by_app', 'time_ran_out', 'unused', 'ended_by_person', 'share_stopped', 'share_expired', 'access_lowered', 'needs_repair', 'account_archived', 'account_deleted', 'app_deleted', 'key_revoked', 'app_suspended', 'bandwidth_used_up'];

    /**
     * `full`: every level it lists works. `partial`: it works with Full access only, or with limits.
     */
    public const SERVICE_SUPPORT = ['full', 'partial'];

    /**
     * `connect` a new account (the default), `repair` an account whose sign-in stopped working, or `change` an account to more access or a later end.
     */
    public const PORTAL_PURPOSE = ['connect', 'repair', 'change'];

    /**
     * `popup` from a listed page (the default); `phone` for a phone app, opened in the phone's own browser sheet; `page` where no popup can open, as a whole page from a form a listed page posts.
     */
    public const PORTAL_FORM = ['popup', 'phone', 'page'];

    /**
     * Where the portal is.
     */
    public const PORTAL_STATUS = ['open', 'completed', 'abandoned', 'cancelled', 'ended'];

    /**
     * Why it did not complete; null otherwise.
     */
    public const PORTAL_REASON = ['declined', 'cancelled', 'expired', 'account_limit', 'unconfirmed'];

    /**
     * `connect` a new account (the default), `repair` an account whose sign-in stopped working, or `change` an account to more access or a later end.
     */
    public const CREATE_PORTAL_PURPOSE = ['connect', 'repair', 'change'];

    /**
     * `popup` from a listed page (the default); `phone` for a phone app, opened in the phone's own browser sheet; `page` where no popup can open, as a whole page from a form a listed page posts.
     */
    public const CREATE_PORTAL_FORM = ['popup', 'phone', 'page'];

    /**
     * `working`; `needs_repair`, when its sign-in stopped working; `archived`, while the person keeps it archived; `ended`, at its end date; `stopped`, when sharing was stopped.
     */
    public const ACCOUNT_STATUS = ['working', 'needs_repair', 'archived', 'ended', 'stopped'];

    /**
     * Why it ended or was stopped; null otherwise.
     */
    public const ACCOUNT_REASON = ['disconnected_by_app', 'stopped_by_person', 'expired', 'disconnected_by_multifactor', 'app_deleted', 'account_deleted', 'unconfirmed'];

    /**
     * `waiting` to be claimed, `live`, or `ended`.
     */
    public const SESSION_STATUS = ['waiting', 'live', 'ended'];

    /**
     * `browser` (the default): entered by a cookie or a typed key, with a live view and a replay. `header`: for a tool that keeps no cookies, entered by a request header, with no live view and no replay.
     */
    public const SESSION_MODE = ['browser', 'header'];

    /**
     * Why it ended; null until it ends.
     */
    public const SESSION_ENDED_REASON = ['tab_closed', 'idle', 'ended_by_app', 'time_ran_out', 'unused', 'ended_by_person', 'share_stopped', 'share_expired', 'access_lowered', 'needs_repair', 'account_archived', 'account_deleted', 'app_deleted', 'key_revoked', 'app_suspended', 'bandwidth_used_up'];

    /**
     * `browser` (the default): entered by a cookie or a typed key, with a live view and a replay. `header`: for a tool that keeps no cookies, entered by a request header, with no live view and no replay.
     */
    public const START_SESSION_MODE = ['browser', 'header'];

    public const LOG_LINE_OUTCOME = ['allowed', 'blocked', 'ended'];

    public const WEBHOOK_DELIVERY_STATUS = ['pending', 'delivered', 'failed'];

    public const EVENT_EVENT = ['account.connected', 'account.access_changed', 'account.needs_repair', 'account.repaired', 'account.disconnected', 'portal.completed', 'portal.abandoned', 'session.started', 'session.ended', 'app.suspended', 'app.unsuspended', 'test'];

    /**
     * The organization's developer plan.
     */
    public const USAGE_PLAN = ['free', 'starter', 'growth', 'scale', 'enterprise'];

    /**
     * Which limit.
     */
    public const LIMIT_ERROR_ERROR_LIMIT = ['api_calls_per_minute', 'new_sessions_per_minute', 'account_sessions_per_minute', 'sessions_at_a_time', 'connected_accounts', 'bandwidth'];

    public const USAGE_STOP_LIMIT = ['connected_accounts', 'bandwidth'];

    /**
     * `waiting` to be claimed, `live`, or `ended`.
     */
    public const SESSIONS_STATUS = ['waiting', 'live', 'ended'];
}
