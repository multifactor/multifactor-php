<?php

declare(strict_types=1);

namespace Multifactor\Tests;

use Multifactor\ApiKey;
use Multifactor\Crypto;
use Multifactor\CryptoException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Every case of the shared file, read from that file (never copied), through the SDK's own cryptography. */
final class SharedCasesTest extends TestCase
{
    private const GROUPS = ['api_key', 'authorization', 'app_secret', 'portal', 'parallax_link', 'session_link', 'session_code', 'start_token', 'envelope', 'confirm', 'webhook', 'encoding'];

    /** @return array<string, mixed> */
    private static function cases(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/../../../packages/shared/lib/crypto/platform/cases.json'), true)['cases'];
    }

    /** @return iterable<string, array{string, int, array<string, mixed>}> */
    public static function every(): iterable
    {
        foreach (self::cases() as $group => $cases) {
            foreach ($cases as $index => $case) {
                yield "{$group}: {$case['name']}" => [$group, $index, $case];
            }
        }
    }

    public function testEveryGroupHasACheck(): void
    {
        $groups = array_keys(self::cases());
        sort($groups);
        $known = self::GROUPS;
        sort($known);
        self::assertSame($known, $groups);
    }

    /** @return array<string, mixed> */
    private static function outcome(callable $step): array
    {
        try {
            return ['result' => $step()];
        } catch (CryptoException $error) {
            return ['error' => $error->errorCode];
        }
    }

    /** @param array<string, mixed> $c @return array<string, mixed> */
    private static function expected(array $c): array
    {
        return array_key_exists('error', $c) ? ['error' => $c['error']] : ['result' => $c['result'] ?? null];
    }

    private static function b64u(string $bytes): string
    {
        return Crypto::toBase64Url($bytes);
    }

    private static function raw(string $text): string
    {
        return Crypto::fromBase64Url($text);
    }

    /** @param array<string, mixed> $c */
    #[DataProvider('every')]
    public function testSharedCase(string $group, int $index, array $c): void
    {
        $i = $c['input'];
        $st = $c['steps'] ?? [];
        $r = $c['result'] ?? null;
        switch ($group) {
            case 'api_key':
                $key = Crypto::formatApiKey($i['key_id'], $i['sent_half'], $i['kept_half']);
                $parsed = ApiKey::parse($key);
                self::assertSame($st['key'], $key);
                self::assertSame($st['length'], strlen($key));
                self::assertSame($st['sent_part'], $parsed->sent);
                self::assertSame($st['authorization'], "Bearer {$parsed->sent}");
                self::assertSame($i['kept_half'], $parsed->kept);
                self::assertSame($r['sent_half_fingerprint'], Crypto::fingerprint($i['sent_half']));
                break;
            case 'authorization':
                $credential = Crypto::readCredential($i['header']);
                $got = match (true) {
                    $credential === null => ['error' => 'unauthorized'],
                    $credential['kind'] === 'whole' => ['error' => 'key_sent_whole', 'result' => ['key_id' => $credential['key_id']]],
                    default => ['result' => ['key_id' => $credential['key_id'], 'sent_half' => $credential['sent']]],
                };
                $want = self::expected($c);
                if (array_key_exists('error', $c) && array_key_exists('result', $c)) {
                    $want['result'] = $r;
                }
                self::assertEquals($want, $got);
                break;
            case 'app_secret':
            case 'envelope':
                if ($group === 'app_secret' && $index === 0) {
                    self::assertSame($r['lock'], Crypto::lockAppSecret($i['app_id'], $i['key_id'], $i['kept_half'], self::raw($i['secret']), self::raw($i['iv'])));
                    self::assertSame($st['lock_key'], self::b64u(Crypto::appSecretLockKey($i['kept_half'], $i['key_id'])));
                    self::assertSame($st['associated_data'], Crypto::appSecretAd($i['app_id'], $i['key_id']));
                    self::assertSame($r['opened'], self::b64u(Crypto::openAppSecret($i['app_id'], $i['key_id'], $i['kept_half'], $r['lock'])));
                } else {
                    self::assertEquals(self::expected($c), self::outcome(fn () => self::b64u(Crypto::openAppSecret($i['app_id'], $i['key_id'], $i['kept_half'], $i['lock']))));
                }
                break;
            case 'portal':
                if ($index === 0) {
                    $halves = Crypto::portalHalves(self::raw($i['secret']), $i['n']);
                    self::assertSame(['page_half' => $st['page_half'], 'api_half' => $st['api_half']], $halves);
                    $shareKey = Crypto::grantWrapKey($i['grant_key'], $i['grant_link_id']);
                    self::assertSame($st['share_key'], self::b64u($shareKey));
                    self::assertSame($st['share_lock_key'], self::b64u(Crypto::shareLockKey($halves)));
                    self::assertSame($st['session_code_key'], self::b64u(Crypto::sessionCodeKey($halves)));
                    self::assertSame($r['share_lock'], Crypto::lockShareKey($halves, $shareKey, self::raw($i['iv'])));
                    self::assertSame($r['opened'], self::b64u(Crypto::openShareKey($halves, $r['share_lock'])));
                } else {
                    $halves = isset($i['secret']) ? Crypto::portalHalves(self::raw($i['secret']), $i['n']) : ['page_half' => $i['page_half'], 'api_half' => $i['api_half']];
                    self::assertEquals(self::expected($c), self::outcome(fn () => self::b64u(Crypto::openShareKey($halves, $i['share_lock']))));
                }
                break;
            case 'parallax_link':
                $key = Crypto::fromHex($i['key']);
                $keys = Crypto::parallaxLinkKeys($key, $i['link_id']);
                self::assertSame("parallax-session-sync/v1:link-salt:{$i['link_id']}", $st['salt']);
                self::assertSame($st['wrap'], self::b64u($keys['wrap']));
                self::assertSame($st['auth'], self::b64u($keys['auth']));
                self::assertSame($r['verifier'], Crypto::parallaxVerifier($key, $i['link_id']));
                break;
            case 'session_link':
                if ($index === 0) {
                    $key = Crypto::fromHex($i['key']);
                    $link = Crypto::newSessionLink(self::raw($i['share_key']), $i['link_id'], $key, self::raw($i['iv']));
                    self::assertSame($r, $link);
                    $keys = Crypto::parallaxLinkKeys($key, $i['link_id']);
                    self::assertSame($st['link_wrap'], self::b64u($keys['wrap']));
                    self::assertSame($st['link_auth'], self::b64u($keys['auth']));
                    self::assertSame($st['associated_data'], Crypto::sessionWrapAd($i['link_id']));
                    self::assertSame($i['share_key'], self::b64u(Crypto::openSessionLink($link['id'], $link['key'], $link['wrapped'])));
                } else {
                    self::assertEquals(self::expected($c), self::outcome(fn () => self::b64u(Crypto::openSessionLink($i['link_id'], $i['key'], $i['wrapped']))));
                }
                break;
            case 'session_code':
                $codeKey = self::raw($i['code_key']);
                if ($index === 0) {
                    self::assertSame($st['body_text'], Crypto::startBodyText($i['link'], $i['mode']));
                    self::assertSame($st['body_hash'], Crypto::startBodyHash($i['link'], $i['mode']));
                    self::assertSame($st['message'], Crypto::sessionCodeMessage($i['account'], $i['link'], $i['mode'], $i['at'], $i['nonce']));
                    $code = Crypto::sessionCode($codeKey, $i['account'], $i['link'], $i['mode'], $i['at'], $i['nonce']);
                    self::assertSame($r, $code);
                    self::assertTrue(Crypto::checkSessionCode($codeKey, $i['account'], $i['link'], $i['mode'], $code));
                } else {
                    $passes = Crypto::checkSessionCode($codeKey, $i['account'], $i['link'], $i['mode'], ['at' => $i['at'], 'nonce' => $i['nonce'], 'mac' => $i['mac']]);
                    self::assertSame(['error' => $c['error']], $passes ? ['result' => true] : ['error' => 'mismatch']);
                }
                break;
            case 'start_token':
                if (!isset($i['current_version']) && !array_key_exists('error', $c)) {
                    $token = Crypto::startToken(self::raw($i['secret']), $i['app_id']);
                    self::assertSame($r['start_token'], $token);
                    self::assertSame($r['fingerprint'], Crypto::fingerprint($token));
                } else {
                    $token = $i['start_token'] ?? Crypto::startToken(self::raw($i['secret']), $i['app_id']);
                    self::assertEquals(self::expected($c), self::outcome(function () use ($i, $token) {
                        Crypto::checkStartToken($i['current_version'] ?? 2, $i['current_fingerprint'], $i['secret_version'] ?? 2, $token);
                        return ['accepted' => true];
                    }));
                }
                break;
            case 'confirm':
                $value = $i['app_value'] ?? $i['receipt'];
                $print = $i['app_value_fingerprint'] ?? $i['receipt_fingerprint'] ?? null;
                if ($print !== null) {
                    self::assertEquals(self::expected($c), Crypto::matchesFingerprint($value, $print) ? ['result' => ['confirmed' => true]] : ['error' => 'mismatch']);
                } elseif (array_key_exists('error', $c)) {
                    self::assertEquals(self::expected($c), self::outcome(fn () => Crypto::fingerprint($value)));
                } else {
                    self::assertEquals(['result' => $r['app_value_fingerprint'] ?? $r['receipt_fingerprint']], self::outcome(fn () => Crypto::fingerprint($value)));
                }
                break;
            case 'webhook':
                $timestamp = (string) $i['timestamp'];
                if (isset($i['secret'])) {
                    self::assertSame($st['signed'], "{$i['id']}.{$timestamp}.{$i['body']}");
                    self::assertSame($r['signature'], Crypto::signWebhook($i['secret'], $i['id'], $timestamp, $i['body']));
                } else {
                    self::assertEquals(self::expected($c), self::outcome(function () use ($i, $timestamp) {
                        Crypto::verifyWebhook($i['secrets'], $i['id'], $timestamp, $i['signature'], $i['body'], $i['now']);
                        return ['verified' => true];
                    }));
                }
                break;
            case 'encoding':
                self::assertEquals(self::expected($c), self::outcome(fn () => bin2hex(Crypto::fromBase64Url($i['text']))));
                break;
            default:
                self::fail("the SDK has no check for the group {$group}");
        }
    }
}
