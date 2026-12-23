<?php

declare(strict_types=1);

namespace Multifactor;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Multifactor\Generated\MultifactorBase;

/**
 * How every call reaches the API: JSON over
 * https://api.multifactor.com/v1 (or MULTIFACTOR_API_URL), the key's sent half as a bearer token
 * and never the kept half, a retry key on every call that makes something, long lists a page at
 * a time, and one error shape. On Guzzle.
 */
final class ApiClient
{
    /** The API's address. Each call's path carries its version, `/v1/...`. */
    public const DEFAULT_API_URL = 'https://api.multifactor.com/v1';
    public const ERRORS_PAGE = 'https://multifactor.com/docs/api/errors';

    public readonly ApiKey $key;
    public readonly string $baseUrl;
    private readonly ClientInterface $http;

    /**
     * @param array{handler?: callable, timeout?: float} $guzzle options for Guzzle's client
     */
    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        private readonly int $maxRetries = 2,
        float $timeout = 60.0,
        array $guzzle = [],
    ) {
        $given = $apiKey ?? self::env('MULTIFACTOR_API_KEY');
        if ($given === null) {
            throw new \InvalidArgumentException('No API key: pass apiKey, or set MULTIFACTOR_API_KEY.');
        }
        $this->key = ApiKey::parse($given);
        $this->baseUrl = self::apiOrigin($baseUrl ?? self::env('MULTIFACTOR_API_URL') ?? self::DEFAULT_API_URL);
        $this->http = new Client(['timeout' => $timeout, 'http_errors' => false] + $guzzle);
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);
        return $value === false || $value === '' ? null : $value;
    }

    /** The address calls are made under: without a trailing `/` or `/v1`. */
    public static function apiOrigin(string $address): string
    {
        return (string) preg_replace('#/v1$#', '', rtrim($address, '/'));
    }

    /** One path parameter, encoded. */
    public static function segment(string $value): string
    {
        return rawurlencode($value);
    }

    /**
     * One call, its answer as an array.
     *
     * @param array<string, mixed>|null $query
     * @param array<string, mixed>|null $body
     */
    public function request(string $method, string $path, ?array $query = null, ?array $body = null, bool $idempotent = false, ?string $idempotencyKey = null): mixed
    {
        $text = $this->send($method, $path, $query, $body, $idempotent, $idempotencyKey);
        return $text === '' ? null : json_decode($text, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * The first page of a list call, and the way to its next.
     *
     * @param array<string, mixed>|null $query
     */
    public function list(string $method, string $path, ?array $query = null): Page
    {
        $fetch = function (?string $cursor) use ($method, $path, $query, &$fetch): Page {
            $asked = $query ?? [];
            if ($cursor !== null) {
                $asked['cursor'] = $cursor;
            }
            return new Page($this->request($method, $path, $asked), $fetch);
        };
        return $fetch(null);
    }

    /**
     * @param array<string, mixed>|null $query
     * @param array<string, mixed>|null $body
     */
    private function send(string $method, string $path, ?array $query, ?array $body, bool $idempotent, ?string $idempotencyKey): string
    {
        $retryKey = $idempotent ? ($idempotencyKey ?? bin2hex(random_bytes(16))) : null;
        $headers = [
            'Accept' => 'application/json',
            'Authorization' => "Bearer {$this->key->sent}",
            'User-Agent' => 'multifactor-php/' . MultifactorBase::VERSION,
        ];
        $options = [];
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $options['body'] = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        }
        if ($retryKey !== null) {
            $headers['Idempotency-Key'] = $retryKey;
        }
        $options['headers'] = $headers;
        $pairs = [];
        foreach ($query ?? [] as $name => $value) {
            if ($value === null) {
                continue;
            }
            foreach (is_array($value) ? $value : [$value] as $item) {
                $pairs[] = rawurlencode((string) $name) . '=' . rawurlencode(is_bool($item) ? ($item ? 'true' : 'false') : (string) $item);
            }
        }
        $uri = $this->baseUrl . $path . ($pairs === [] ? '' : '?' . implode('&', $pairs));
        // Safe to send again: a read, a removal, or a call with a retry key.
        $safe = $method === 'GET' || $method === 'DELETE' || $retryKey !== null;
        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $this->http->request($method, $uri, $options);
            } catch (GuzzleException $error) {
                if ($safe && $attempt < $this->maxRetries) {
                    usleep((int) (self::backoff($attempt) * 1e6));
                    continue;
                }
                throw new ConnectionException("Could not reach the Multifactor API at {$this->baseUrl}.", 0, $error);
            }
            $status = $response->getStatusCode();
            $text = (string) $response->getBody();
            if ($status >= 200 && $status < 300) {
                return $text;
            }
            $error = self::errorFrom($status, $text, $response->getHeaderLine('Retry-After'));
            $wait = $this->retryWait($error, $safe, $attempt);
            if ($wait === null) {
                throw $error;
            }
            usleep((int) ($wait * 1e6));
        }
    }

    private function retryWait(MultifactorException $error, bool $safe, int $attempt): ?float
    {
        if ($attempt >= $this->maxRetries) {
            return null;
        }
        if ($error->status === 429) {
            // A refused call changed nothing, so it is always safe to send again, when the wait
            // is short enough to be worth it.
            $wait = $error->retryAfter ?? self::backoff($attempt);
            return $wait <= 60 ? $wait : null;
        }
        return $safe && in_array($error->status, [502, 503, 504], true) ? self::backoff($attempt) : null;
    }

    public static function errorFrom(int $status, string $text, string $retryAfter = ''): MultifactorException
    {
        $wait = is_numeric($retryAfter) && (float) $retryAfter >= 0 ? (float) $retryAfter : null;
        $parsed = json_decode($text, true);
        $inner = is_array($parsed) ? ($parsed['error'] ?? null) : null;
        if (is_array($inner) && is_string($inner['code'] ?? null) && is_string($inner['message'] ?? null)) {
            if (!is_string($inner['docs_url'] ?? null)) {
                $inner['docs_url'] = self::ERRORS_PAGE . '#' . $inner['code'];
            }
            return new MultifactorException($status, $inner, $wait);
        }
        // One IP address that calls too often is refused before the API, which can then add no code.
        $limited = $status === 429;
        return new MultifactorException($status, [
            'code' => $limited ? 'rate_limited' : "http_{$status}",
            'message' => "The API answered {$status} without an error of its own.",
            'docs_url' => self::ERRORS_PAGE . ($limited ? '#rate_limited' : ''),
        ], $wait);
    }

    private static function backoff(int $attempt): float
    {
        $base = min(8.0, 0.5 * 2 ** $attempt);
        return $base / 2 + (mt_rand() / mt_getrandmax()) * $base / 2;
    }
}
