<?php

declare(strict_types=1);

namespace Multifactor;

/**
 * Checking a webhook in one call: Standard Webhooks 1.0.0, the headers webhook-id,
 * webhook-timestamp and webhook-signature, and the endpoint's whsec_ secret. It refuses one that
 * is more than five minutes old.
 */
final class Webhooks
{
    /**
     * Check a delivery, and give its event.
     *
     * @param array<string, string|list<string>> $headers the request's headers, by any case
     * @param string|list<string> $secrets the endpoint's secret, or both while a roll's old one signs
     * @return array<string, mixed>
     */
    public static function verify(string $body, array $headers, string|array $secrets, ?int $now = null): array
    {
        $header = static function (string $name) use ($headers): string {
            foreach ($headers as $key => $value) {
                if (strtolower((string) $key) === $name) {
                    return is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
                }
            }
            throw new WebhookVerificationException('malformed', "The delivery has no {$name} header.");
        };
        try {
            Crypto::verifyWebhook((array) $secrets, $header('webhook-id'), $header('webhook-timestamp'), $header('webhook-signature'), $body, $now ?? time());
        } catch (CryptoException $error) {
            throw new WebhookVerificationException($error->errorCode, $error->getMessage());
        }
        $event = json_decode($body, true);
        if (!is_array($event)) {
            throw new WebhookVerificationException('malformed', "The delivery's body is not an event.");
        }
        return $event;
    }
}
