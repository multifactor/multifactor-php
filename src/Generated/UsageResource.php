<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `usage`. */
class UsageResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * Get usage
     *
     * The organization's developer plan, and its three counts against it, counted across all of its apps: connected accounts, bandwidth this month, and sessions at a time, each with this app's part. And the stop in force, if any.
     *
     * @return array Usage
     */
    public function get()
    {
        return $this->api->request('GET', '/v1/usage');
    }
}
