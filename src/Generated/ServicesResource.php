<?php

// Generated from apps/api/public/openapi.json by sdks/generator. Do not edit.

declare(strict_types=1);

namespace Multifactor\Generated;

use Multifactor\ApiClient;
use Multifactor\Page;

/** The calls of `services`. */
class ServicesResource
{

    public function __construct(protected readonly ApiClient $api)
    {
    }

    /**
     * List services
     *
     * The sites Multifactor lists, a page at a time, with the access levels each has. Search with `q`, by name or domain.
     *
     * @return Page Pages of Service
     */
    public function list(?string $q = null, ?int $limit = null, ?string $cursor = null)
    {
        return $this->api->list('GET', '/v1/services', query: ['q' => $q, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Get a service
     *
     * One service, with its access levels, sign-in methods, and, where it has Custom, its groups and actions.
     *
     * @return array Service
     */
    public function get(string $serviceId)
    {
        return $this->api->request('GET', '/v1/services/' . ApiClient::segment($serviceId));
    }
}
