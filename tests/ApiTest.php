<?php

declare(strict_types=1);

namespace Multifactor\Tests;

use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Multifactor\ApiKey;
use Multifactor\Crypto;
use Multifactor\Generated\Calls;
use Multifactor\Generated\MultifactorBase;
use Multifactor\Multifactor;
use Multifactor\MultifactorException;
use Multifactor\Webhooks;
use Multifactor\WebhookVerificationException;
use PHPUnit\Framework\TestCase;

/**
 * The SDK against the real API, on the stack that sdks/test-stack.mjs boots:
 * MULTIFACTOR_TEST_API_URL and MULTIFACTOR_TEST_API_KEY. No mocks: every request reaches the real
 * API Worker and a real Postgres. Guzzle's own history records what each request carried, so the
 * test can say no call ever sent the key's kept half.
 */
final class ApiTest extends TestCase
{
    private const ERRORS_PAGE = 'https://multifactor.com/docs/api/errors';
    private const IDS = [
        'service_id' => 'svc_00000000000000000000000000000000', 'portal_id' => 'prt_000000000000', 'account_id' => 'acc_000000000000',
        'session_id' => 'ses_000000000000', 'endpoint_id' => 'we_000000000000', 'event_id' => 'evt_000000000000', 'delivery_id' => 'wd_000000000000',
    ];

    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];
    private string $url = '';
    private string $key = '';

    protected function setUp(): void
    {
        $this->url = (string) getenv('MULTIFACTOR_TEST_API_URL');
        $this->key = (string) getenv('MULTIFACTOR_TEST_API_KEY');
        self::need('MULTIFACTOR_TEST_API_URL', 'MULTIFACTOR_TEST_API_KEY');
    }

    private static function set(string $name): bool
    {
        return (string) getenv($name) !== '';
    }

    /** A skip, unless MULTIFACTOR_TEST_NO_SKIPS is set: then every test must run. */
    private static function skipBecause(string $message): never
    {
        if (self::set('MULTIFACTOR_TEST_NO_SKIPS')) {
            self::fail("{$message}: MULTIFACTOR_TEST_NO_SKIPS is set, so every test runs");
        }
        self::markTestSkipped($message);
    }

    /**
     * The test stack's values (npm run sdks:test-stack). Its address and key must be there in CI,
     * where the job starts the stack. A value it gives only once another part has landed (a
     * connected account, the webhook inbox) skips the test.
     */
    private static function need(string ...$names): void
    {
        $missing = array_values(array_filter($names, static fn (string $name): bool => !self::set($name)));
        if ($missing === []) {
            return;
        }
        $message = 'needs ' . implode(', ', $missing) . ' from the test stack (npm run sdks:test-stack)';
        if (self::set('CI') && array_intersect($missing, ['MULTIFACTOR_TEST_API_URL', 'MULTIFACTOR_TEST_API_KEY']) !== []) {
            self::fail("{$message}: the job starts the stack");
        }
        self::skipBecause($message);
    }

    /** A call to a route this branch may not serve yet: not_implemented skips. */
    private static function built(string $route, callable $call): mixed
    {
        try {
            return $call();
        } catch (MultifactorException $error) {
            if ($error->errorCode !== 'not_implemented') {
                throw $error;
            }
            self::skipBecause("{$route} answers not_implemented on this branch");
        }
    }

    private function client(?string $key = null, int $maxRetries = 0): Multifactor
    {
        $stack = HandlerStack::create();
        $stack->push(Middleware::history($this->history));
        return new Multifactor($key ?? $this->key, $this->url, $maxRetries, 60.0, ['handler' => $stack]);
    }

    private function assertOnlyTheSentPart(): void
    {
        $parsed = ApiKey::parse($this->key);
        self::assertNotEmpty($this->history);
        foreach ($this->history as $entry) {
            $request = $entry['request'];
            self::assertSame("Bearer {$parsed->sent}", $request->getHeaderLine('Authorization'));
            self::assertStringNotContainsString((string) $parsed->kept, (string) $request->getUri());
            self::assertStringNotContainsString((string) $parsed->kept, (string) $request->getBody());
        }
    }

    public function testEveryCallReachesItsRouteAndEveryRefusalHasTheOneErrorShape(): void
    {
        // The generated calls themselves: the client's own portals and sessions fill what only a
        // key with its app's secret can make.
        $multifactor = new MultifactorBase($this->client()->api);
        foreach (Calls::all() as $call) {
            try {
                ($call['invoke'])($multifactor, self::IDS);
            } catch (MultifactorException $error) {
                self::assertNotSame('There is no such call.', $error->apiMessage, $call['operation_id']);
                self::assertSame(self::ERRORS_PAGE . '#' . $error->errorCode, $error->docsUrl, $call['operation_id']);
            }
        }
        $reached = array_map(static fn (array $entry): string => $entry['request']->getMethod() . ' ' . $entry['request']->getUri()->getPath(), $this->history);
        foreach (Calls::all() as $call) {
            $path = preg_replace_callback('/\{(\w+)\}/', static fn (array $m): string => self::IDS[$m[1]], $call['route']);
            self::assertContains("{$call['http_method']} {$path}", $reached, $call['operation_id']);
        }
        $this->assertOnlyTheSentPart();
    }

    public function testAListComesAPageAtATime(): void
    {
        $multifactor = $this->client();
        // The stack's own catalog of services, which every page of one list reads.
        $whole = array_map(static fn (array $service): string => $service['id'], $multifactor->services->list(limit: 100)->data);
        self::assertGreaterThanOrEqual(2, count($whole), 'the stack lists at least two services: two pages of one');
        $first = $multifactor->services->list(limit: 1);
        self::assertCount(1, $first->data);
        self::assertTrue($first->hasNextPage());
        $ids = array_map(static fn (array $service): string => $service['id'], iterator_to_array($first));
        self::assertSame($whole, array_slice($ids, 0, count($whole)));
        self::assertSame(array_values(array_unique($ids)), array_values($ids));
        $this->assertOnlyTheSentPart();
    }

    public function testTheSameRetryKeyGivesTheSameAnswer(): void
    {
        $multifactor = $this->client();
        $retryKey = bin2hex(random_bytes(16));
        $body = ['url' => 'https://retry-' . bin2hex(random_bytes(4)) . '.example.com/hooks'];
        $first = self::built('POST /v1/webhook_endpoints', fn () => $multifactor->webhookEndpoints->create($body, $retryKey));
        $again = $multifactor->webhookEndpoints->create($body, $retryKey);
        $other = $multifactor->webhookEndpoints->create($body);
        try {
            self::assertSame($first['id'], $again['id']);
            self::assertNotSame($first['id'], $other['id']);
        } finally {
            $multifactor->webhookEndpoints->delete($first['id']);
            $multifactor->webhookEndpoints->delete($other['id']);
        }
    }

    public function testAnUnknownIdIsAnErrorWithTheApisCodeSentenceAndDocsLink(): void
    {
        try {
            $this->client()->services->get(self::IDS['service_id']);
            self::fail('no error');
        } catch (MultifactorException $error) {
            self::assertSame([404, 'not_found'], [$error->status, $error->errorCode]);
            self::assertSame(self::ERRORS_PAGE . '#not_found', $error->docsUrl);
            self::assertStringContainsString('(not_found: ' . self::ERRORS_PAGE . '#not_found)', $error->getMessage());
        }
    }

    public function testAKeyOurApiNeverMadeIsUnauthorized(): void
    {
        $half = static fn (): string => Crypto::toBase64Url(random_bytes(32));
        try {
            $this->client('mf_' . Crypto::randomBase32(12) . '.' . $half() . '.' . $half())->services->list();
            self::fail('no error');
        } catch (MultifactorException $error) {
            self::assertSame([401, 'unauthorized'], [$error->status, $error->errorCode]);
        }
    }

    public function testACallThatCloudflareRefusesForItsIpAddressIsRateLimitedToo(): void
    {
        self::need('MULTIFACTOR_TEST_LIMITED_URL');
        try {
            (new Multifactor($this->key, (string) getenv('MULTIFACTOR_TEST_LIMITED_URL'), 0))->services->list();
            self::fail('no error');
        } catch (MultifactorException $error) {
            self::assertSame([429, 'rate_limited'], [$error->status, $error->errorCode]);
            self::assertSame(self::ERRORS_PAGE . '#rate_limited', $error->docsUrl);
            self::assertSame(60.0, $error->retryAfter);
        }
    }

    public function testAPortalIsMadeWithItsHalvesByTheSdkAlone(): void
    {
        $multifactor = $this->client();
        $portal = self::built('POST /v1/portals', fn () => $multifactor->portals->create(['purpose' => 'connect', 'access' => 'read_only']));
        self::assertStringStartsWith('prt_', $portal['id']);
        self::assertSame(43, strlen($portal['page_half']));
        $multifactor->portals->cancel($portal['id']);
        $this->assertOnlyTheSentPart();
    }

    public function testASessionStartsFromTheSdkAlone(): void
    {
        self::need('MULTIFACTOR_TEST_ACCOUNT');
        $account = (string) getenv('MULTIFACTOR_TEST_ACCOUNT');
        // The start waits out the API's limit on new sessions a minute (5 per account), as the SDK
        // does by default (Retry-After): the job runs this suite once per PHP, back to back, on the
        // stack's one account.
        $multifactor = $this->client(null, 2);
        $session = self::built('POST /v1/sessions', fn () => $multifactor->sessions->start(['account' => $account]));
        try {
            self::assertStringStartsWith('ses_', $session['id']);
            self::assertSame(64, strlen($session->key()));
            self::assertSame(['x-multifactor-session-key' => $session->key()], $session->header());
            self::assertSame('__Host-plx-session-sync-key', $session->cookie()['name']);
            self::assertStringNotContainsString($session->key(), (string) json_encode($session));
            self::assertSame('ended', $session->end()['status']);
            $this->assertOnlyTheSentPart();
        } finally {
            // However the test ends, the session ends, so none is left running on the stack's one
            // account. Ending an ended session changes nothing.
            $session->end();
        }
    }

    public function testAWebhookFromTheRealSenderIsAcceptedAndRefusedOnceMoreThanFiveMinutesOld(): void
    {
        self::need('MULTIFACTOR_TEST_WEBHOOK_URL', 'MULTIFACTOR_TEST_WEBHOOK_INBOX');
        $multifactor = $this->client();
        $endpoint = self::built(
            'POST /v1/webhook_endpoints',
            fn () => $multifactor->webhookEndpoints->create(['url' => (string) getenv('MULTIFACTOR_TEST_WEBHOOK_URL')])
        );
        try {
            $delivery = $multifactor->webhookEndpoints->test($endpoint['id']);
            $found = null;
            for ($i = 0; $i < 60 && $found === null; $i++) {
                $items = json_decode((string) file_get_contents((string) getenv('MULTIFACTOR_TEST_WEBHOOK_INBOX')), true);
                foreach ($items as $item) {
                    if (str_contains($item['body'], $delivery['event'])) {
                        $found = $item;
                    }
                }
                if ($found === null) {
                    sleep(1);
                }
            }
            self::assertNotNull($found, "the stack's sender delivered nothing");
            $at = 0;
            foreach ($found['headers'] as $name => $value) {
                if (strtolower($name) === 'webhook-timestamp') {
                    $at = (int) $value;
                }
            }
            $event = Webhooks::verify($found['body'], $found['headers'], $endpoint['secret'], $at + 1);
            self::assertSame($delivery['event'], $event['id']);
            try {
                Webhooks::verify($found['body'], $found['headers'], $endpoint['secret'], $at + 301);
                self::fail('six minutes later, accepted');
            } catch (WebhookVerificationException $error) {
                self::assertSame('too_old', $error->errorCode);
            }
        } finally {
            $multifactor->webhookEndpoints->delete($endpoint['id']);
        }
    }
}
