<?php

declare(strict_types=1);

namespace Multifactor;

/**
 * The developer platform's cryptography, by hand: the same steps as the shared
 * module, which its shared cases pin and every SDK runs unchanged. Symmetric only,
 * from PHP's own functions: openssl_encrypt (AES-256-GCM), hash_hkdf, hash_hmac and hash
 * (SHA-384, and SHA-256 where an older format fixes it), and hash_equals. No public-key code.
 */
final class Crypto
{
    private const PLATFORM_V1 = 'multifactor.platform.v1';
    private const SESSION_CODE_V1 = 'multifactor.session.v1';
    private const METHOD_AES256GCM = 'mf.v1.aes256gcm';
    private const SECRET_BYTES = 32;
    private const CODE_KEY_BYTES = 48;
    private const IV_BYTES = 12;
    private const TAG_BYTES = 16;
    private const WEBHOOK_TOLERANCE_SECONDS = 300;
    private const PARALLAX_DOMAIN = 'parallax-session-sync/v1';
    private const BASE32_LOWER = 'abcdefghijklmnopqrstuvwxyz234567';

    private static function label(string $name): string
    {
        return self::PLATFORM_V1 . ' ' . $name;
    }

    private static function refuse(string $code, string $message): never
    {
        throw new CryptoException($code, $message);
    }

    // ---------------------------------------------------------------- encoding

    public static function toBase64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /** Strict: padding, `+`, `/`, white space, a length no encoding gives, or unused bits set are refused. */
    public static function fromBase64Url(string $text): string
    {
        if (!preg_match('/^[A-Za-z0-9_-]*$/', $text) || strlen($text) % 4 === 1) {
            self::refuse('malformed', 'Not base64url.');
        }
        $data = base64_decode(strtr($text, '-_', '+/') . str_repeat('=', (4 - strlen($text) % 4) % 4), true);
        if ($data === false || self::toBase64Url($data) !== $text) {
            self::refuse('malformed', 'Not base64url.');
        }
        return $data;
    }

    /** Lower-case hex only, as Parallax writes its keys. */
    public static function fromHex(string $text): string
    {
        if (!preg_match('/^(?:[0-9a-f]{2})*$/', $text)) {
            self::refuse('malformed', 'Not lower-case hex.');
        }
        return (string) hex2bin($text);
    }

    private static function decodeSecret(string $text, int $length = self::SECRET_BYTES): string
    {
        $data = self::fromBase64Url($text);
        if (strlen($data) !== $length) {
            self::refuse('malformed', "Expected {$length} bytes, got " . strlen($data) . '.');
        }
        return $data;
    }

    public static function randomBase32(int $length): string
    {
        $out = '';
        foreach (str_split(random_bytes($length)) as $byte) {
            $out .= self::BASE32_LOWER[ord($byte) % 32];
        }
        return $out;
    }

    // ---------------------------------------------------------------- primitives

    private static function hkdf(string $hash, string $ikm, string $salt, string $info, int $length): string
    {
        // An empty salt is HashLen zero bytes, as RFC 5869 says.
        return hash_hkdf($hash, $ikm, $length, $info, $salt);
    }

    /** base64url of the SHA-384 of a 32-byte value's bytes. */
    public static function fingerprint(string $value): string
    {
        return self::toBase64Url(hash('sha384', self::decodeSecret($value), true));
    }

    public static function matchesFingerprint(string $value, string $expected): bool
    {
        try {
            return hash_equals($expected, self::fingerprint($value));
        } catch (CryptoException) {
            return false;
        }
    }

    // ---------------------------------------------------------------- envelopes

    /** @return array{m: string, iv: string, ct: string} */
    public static function lock(string $key, string $plaintext, string $ad = '', ?string $iv = null): array
    {
        $iv ??= random_bytes(self::IV_BYTES);
        if (strlen($key) !== self::SECRET_BYTES || strlen($iv) !== self::IV_BYTES) {
            self::refuse('malformed', 'A 32-byte key, a 12-byte IV.');
        }
        $tag = '';
        $ct = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $ad, self::TAG_BYTES);
        return ['m' => self::METHOD_AES256GCM, 'iv' => self::toBase64Url($iv), 'ct' => self::toBase64Url($ct . $tag)];
    }

    /** Opens a locked value, refusing an unknown method before anything else. */
    public static function unlock(string $key, mixed $envelope, string $ad = ''): string
    {
        if (!is_array($envelope) || !is_string($envelope['m'] ?? null) || !is_string($envelope['iv'] ?? null) || !is_string($envelope['ct'] ?? null)) {
            self::refuse('malformed', 'Not a locked value.');
        }
        if ($envelope['m'] !== self::METHOD_AES256GCM) {
            self::refuse('unknown_method', 'Unknown method "' . $envelope['m'] . '".');
        }
        $iv = self::fromBase64Url($envelope['iv']);
        $ct = self::fromBase64Url($envelope['ct']);
        if (strlen($key) !== self::SECRET_BYTES || strlen($iv) !== self::IV_BYTES || strlen($ct) < self::TAG_BYTES) {
            self::refuse('malformed', 'Not a locked value.');
        }
        $plain = openssl_decrypt(substr($ct, 0, -self::TAG_BYTES), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, substr($ct, -self::TAG_BYTES), $ad);
        if ($plain === false) {
            self::refuse('wrong_key', 'The locked value did not open.');
        }
        return $plain;
    }

    // ---------------------------------------------------------------- the API key

    public static function formatApiKey(string $keyId, string $sent, string $kept): string
    {
        $half = '/^[A-Za-z0-9_-]{43}$/';
        if (!preg_match('/^[a-z2-7]{12}$/', $keyId) || !preg_match($half, $sent) || !preg_match($half, $kept)) {
            self::refuse('malformed', "Not an API key's parts.");
        }
        self::decodeSecret($sent);
        self::decodeSecret($kept);
        return "mf_{$keyId}.{$sent}.{$kept}";
    }

    /**
     * Reads an Authorization header as our API does: null when it does not parse.
     *
     * @return array{kind: string, key_id: string, sent?: string}|null
     */
    public static function readCredential(?string $header): ?array
    {
        if ($header === null || !str_starts_with($header, 'Bearer mf_')) {
            return null;
        }
        $rest = substr($header, strlen('Bearer mf_'));
        if (preg_match('/\s/', $rest)) {
            return null;
        }
        $parts = explode('.', $rest);
        if (!preg_match('/^[a-z2-7]{12}$/', $parts[0])) {
            return null;
        }
        if (count($parts) >= 3) {
            return ['kind' => 'whole', 'key_id' => $parts[0]];
        }
        if (count($parts) !== 2 || !preg_match('/^[A-Za-z0-9_-]{43}$/', $parts[1])) {
            return null;
        }
        try {
            self::decodeSecret($parts[1]);
        } catch (CryptoException) {
            return null;
        }
        return ['kind' => 'sent', 'key_id' => $parts[0], 'sent' => $parts[1]];
    }

    // ---------------------------------------------------------------- the app's secret

    public static function appSecretLockKey(string $kept, string $keyId): string
    {
        return self::hkdf('sha384', self::decodeSecret($kept), $keyId, self::label('app-secret'), self::SECRET_BYTES);
    }

    public static function appSecretAd(string $appId, string $keyId): string
    {
        return "{$appId}\n{$keyId}";
    }

    /** @return array{m: string, iv: string, ct: string} */
    public static function lockAppSecret(string $appId, string $keyId, string $kept, string $secret, ?string $iv = null): array
    {
        if (strlen($secret) !== self::SECRET_BYTES) {
            self::refuse('malformed', "An app's secret is 32 bytes.");
        }
        return self::lock(self::appSecretLockKey($kept, $keyId), $secret, self::appSecretAd($appId, $keyId), $iv);
    }

    public static function openAppSecret(string $appId, string $keyId, string $kept, mixed $locked): string
    {
        $secret = self::unlock(self::appSecretLockKey($kept, $keyId), $locked, self::appSecretAd($appId, $keyId));
        if (strlen($secret) !== self::SECRET_BYTES) {
            self::refuse('malformed', "An app's secret is 32 bytes.");
        }
        return $secret;
    }

    // ---------------------------------------------------------------- a portal's halves

    public static function newPortalSalt(): string
    {
        return self::toBase64Url(random_bytes(self::SECRET_BYTES));
    }

    /** @return array{page_half: string, api_half: string} */
    public static function portalHalves(string $secret, string $n): array
    {
        if (strlen($secret) !== self::SECRET_BYTES) {
            self::refuse('malformed', "An app's secret is 32 bytes.");
        }
        $salt = self::decodeSecret($n);
        return [
            'page_half' => self::toBase64Url(self::hkdf('sha384', $secret, $salt, self::label('page-half'), self::SECRET_BYTES)),
            'api_half' => self::toBase64Url(self::hkdf('sha384', $secret, $salt, self::label('api-half'), self::SECRET_BYTES)),
        ];
    }

    /** @param array{page_half: string, api_half: string} $halves */
    private static function joined(array $halves): string
    {
        return self::decodeSecret($halves['page_half']) . self::decodeSecret($halves['api_half']);
    }

    /** @param array{page_half: string, api_half: string} $halves */
    public static function shareLockKey(array $halves): string
    {
        return self::hkdf('sha384', self::joined($halves), '', self::label('share-lock'), self::SECRET_BYTES);
    }

    /**
     * @param array{page_half: string, api_half: string} $halves
     * @return array{m: string, iv: string, ct: string}
     */
    public static function lockShareKey(array $halves, string $shareKey, ?string $iv = null): array
    {
        if (strlen($shareKey) !== self::SECRET_BYTES) {
            self::refuse('malformed', "A share's key is 32 bytes.");
        }
        return self::lock(self::shareLockKey($halves), $shareKey, '', $iv);
    }

    /** @param array{page_half: string, api_half: string} $halves */
    public static function openShareKey(array $halves, mixed $locked): string
    {
        $shareKey = self::unlock(self::shareLockKey($halves), $locked);
        if (strlen($shareKey) !== self::SECRET_BYTES) {
            self::refuse('malformed', "A share's key is 32 bytes.");
        }
        return $shareKey;
    }

    // ---------------------------------------------------------------- Parallax's link format

    /**
     * Parallax's deriveLinkKeys: HKDF-SHA-256 into a wrap key and an auth key.
     *
     * @return array{wrap: string, auth: string}
     */
    public static function parallaxLinkKeys(string $key, string $linkId): array
    {
        if (strlen($key) !== self::SECRET_BYTES) {
            self::refuse('malformed', "A link's key is 32 bytes.");
        }
        $salt = self::PARALLAX_DOMAIN . ':link-salt:' . $linkId;
        return [
            'wrap' => self::hkdf('sha256', $key, $salt, self::PARALLAX_DOMAIN . ':link-wrap', self::SECRET_BYTES),
            'auth' => self::hkdf('sha256', $key, $salt, self::PARALLAX_DOMAIN . ':link-auth', self::SECRET_BYTES),
        ];
    }

    public static function parallaxVerifier(string $key, string $linkId): string
    {
        return hash('sha256', self::parallaxLinkKeys($key, $linkId)['auth']);
    }

    public static function grantWrapKey(string $grantKeyHex, string $grantLinkId): string
    {
        $key = self::fromHex($grantKeyHex);
        if (strlen($key) !== self::SECRET_BYTES) {
            self::refuse('malformed', "A link's key is 64 hex.");
        }
        return self::parallaxLinkKeys($key, $grantLinkId)['wrap'];
    }

    public static function sessionWrapAd(string $linkId): string
    {
        return self::PARALLAX_DOMAIN . ':wrapped-grant:' . $linkId;
    }

    /** @return array{id: string, key: string, verifier: string, wrapped: array{m: string, iv: string, ct: string}} */
    public static function newSessionLink(string $shareKey, ?string $linkId = null, ?string $key = null, ?string $iv = null): array
    {
        if (strlen($shareKey) !== self::SECRET_BYTES) {
            self::refuse('malformed', "A share's key is 32 bytes.");
        }
        $linkId ??= self::randomBase32(16);
        if (!preg_match('/^[a-z2-7]{16}$/', $linkId)) {
            self::refuse('malformed', 'Not a link id.');
        }
        $key ??= random_bytes(self::SECRET_BYTES);
        $wrapped = self::lock(self::parallaxLinkKeys($key, $linkId)['wrap'], $shareKey, self::sessionWrapAd($linkId), $iv);
        return ['id' => $linkId, 'key' => bin2hex($key), 'verifier' => self::parallaxVerifier($key, $linkId), 'wrapped' => $wrapped];
    }

    public static function openSessionLink(string $linkId, string $keyHex, mixed $wrapped): string
    {
        return self::unlock(self::parallaxLinkKeys(self::fromHex($keyHex), $linkId)['wrap'], $wrapped, self::sessionWrapAd($linkId));
    }

    // ---------------------------------------------------------------- the keyed code

    /** @param array{page_half: string, api_half: string} $halves */
    public static function sessionCodeKey(array $halves): string
    {
        return self::hkdf('sha384', self::joined($halves), '', self::label('session-code'), self::CODE_KEY_BYTES);
    }

    /** @param array{id: string, verifier: string, wrapped: array{m: string, iv: string, ct: string}} $link */
    public static function startBodyText(array $link, string $mode): string
    {
        return implode("\n", [$link['id'], $link['verifier'], $link['wrapped']['m'], $link['wrapped']['iv'], $link['wrapped']['ct'], $mode]);
    }

    /** @param array{id: string, verifier: string, wrapped: array{m: string, iv: string, ct: string}} $link */
    public static function startBodyHash(array $link, string $mode): string
    {
        return self::toBase64Url(hash('sha384', self::startBodyText($link, $mode), true));
    }

    /** @param array{id: string, verifier: string, wrapped: array{m: string, iv: string, ct: string}} $link */
    public static function sessionCodeMessage(string $account, array $link, string $mode, int $at, string $nonce): string
    {
        if ($at < 0) {
            self::refuse('malformed', 'A time in whole seconds.');
        }
        return implode("\n", [self::SESSION_CODE_V1, $account, $link['id'], self::startBodyHash($link, $mode), (string) $at, $nonce]);
    }

    /**
     * @param array{id: string, verifier: string, wrapped: array{m: string, iv: string, ct: string}} $link
     * @return array{at: int, nonce: string, mac: string}
     */
    public static function sessionCode(string $codeKey, string $account, array $link, string $mode, ?int $at = null, ?string $nonce = null): array
    {
        $at ??= time();
        $nonce ??= self::toBase64Url(random_bytes(16));
        $message = self::sessionCodeMessage($account, $link, $mode, $at, $nonce);
        return ['at' => $at, 'nonce' => $nonce, 'mac' => self::toBase64Url(hash_hmac('sha384', $message, $codeKey, true))];
    }

    /**
     * @param array{id: string, verifier: string, wrapped: array{m: string, iv: string, ct: string}} $link
     * @param array{at: int, nonce: string, mac: string} $code
     */
    public static function checkSessionCode(string $codeKey, string $account, array $link, string $mode, array $code): bool
    {
        try {
            return hash_equals(self::sessionCode($codeKey, $account, $link, $mode, $code['at'], $code['nonce'])['mac'], (string) $code['mac']);
        } catch (CryptoException) {
            return false;
        }
    }

    // ---------------------------------------------------------------- the start token

    public static function startToken(string $secret, string $appId): string
    {
        if (strlen($secret) !== self::SECRET_BYTES) {
            self::refuse('malformed', "An app's secret is 32 bytes.");
        }
        return self::toBase64Url(self::hkdf('sha384', $secret, $appId, self::label('start-token'), self::SECRET_BYTES));
    }

    public static function checkStartToken(int $currentVersion, string $currentFingerprint, int $secretVersion, string $token): void
    {
        if ($secretVersion !== $currentVersion) {
            self::refuse('secret_replaced', "This app's secret was replaced. Start sessions with the current secret.");
        }
        if (!self::matchesFingerprint($token, $currentFingerprint)) {
            self::refuse('mismatch', 'The start token does not match.');
        }
    }

    // ---------------------------------------------------------------- Standard Webhooks

    private static function webhookKey(string $secret): string
    {
        if (!str_starts_with($secret, 'whsec_')) {
            self::refuse('malformed', 'A webhook secret starts whsec_.');
        }
        $key = base64_decode(substr($secret, strlen('whsec_')), true);
        if ($key === false) {
            self::refuse('malformed', 'Not base64.');
        }
        if (strlen($key) < 24 || strlen($key) > 64) {
            self::refuse('malformed', 'A webhook secret is 24 to 64 bytes.');
        }
        return $key;
    }

    public static function signWebhook(string $secret, string $id, string $timestamp, string $body): string
    {
        return 'v1,' . base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", self::webhookKey($secret), true));
    }

    /** @param list<string> $secrets */
    public static function verifyWebhook(array $secrets, string $id, string $timestamp, string $signature, string $body, int $now): void
    {
        if (!preg_match('/^\d{1,18}$/', $timestamp) || abs($now - (int) $timestamp) > self::WEBHOOK_TOLERANCE_SECONDS) {
            self::refuse('too_old', "The webhook's timestamp is too old or too new.");
        }
        $offered = array_filter(explode(' ', $signature), static fn (string $part): bool => $part !== '');
        foreach ($secrets as $secret) {
            $expected = self::signWebhook($secret, $id, $timestamp, $body);
            foreach ($offered as $candidate) {
                if (hash_equals($expected, $candidate)) {
                    return;
                }
            }
        }
        self::refuse('mismatch', 'No webhook signature matched.');
    }
}
