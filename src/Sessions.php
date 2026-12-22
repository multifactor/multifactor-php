<?php

declare(strict_types=1);

namespace Multifactor;

use Multifactor\Generated\AccountsResource;
use Multifactor\Generated\SessionsResource;

/** The session calls; `start` starts a session by itself. */
final class Sessions extends SessionsResource
{
    private const FILLED = ['link', 'code', 'secret_version', 'start_token'];

    public function __construct(ApiClient $api, private readonly AppSecrets $secrets, private readonly AccountsResource $accounts)
    {
        parent::__construct($api);
    }

    /**
     * Start a session on a connected account: one visit, by one browser. The SDK opens
     * the share with the halves of its own version of the app's secret, makes the session's link
     * and key itself (our API never sees the key), proves the start with the share's
     * keyed code, and sends the start token of the app's current secret.
     *
     * @param array<string, mixed> $body
     * @return StartedSession
     */
    public function start(array $body, ?string $idempotencyKey = null)
    {
        $given = array_diff_key($body, array_flip(self::FILLED));
        $account = $this->accounts->get((string) $given['account']);
        $halves = Crypto::portalHalves($this->secrets->version((int) $account['secret_version']), $account['n']);
        $shareKey = Crypto::openShareKey($halves, $account['share_key']);
        $codeKey = Crypto::sessionCodeKey($halves);
        $mode = $given['mode'] ?? 'browser';
        for ($attempt = 0; ; $attempt++) {
            $link = Crypto::newSessionLink($shareKey);
            $startLink = ['id' => $link['id'], 'verifier' => $link['verifier'], 'wrapped' => $link['wrapped']];
            $code = Crypto::sessionCode($codeKey, $account['id'], $startLink, $mode);
            [$appId, $version, $secret] = $this->secrets->current();
            $sent = ['mode' => $mode, 'link' => $startLink, 'code' => $code, 'secret_version' => $version, 'start_token' => Crypto::startToken($secret, $appId)] + $given;
            try {
                return new StartedSession(parent::start($sent, $attempt === 0 ? $idempotencyKey : null), $link['key'], $this);
            } catch (MultifactorException $error) {
                if ($attempt > 0 || $error->errorCode !== 'secret_replaced') {
                    throw $error;
                }
                $this->secrets->forget();
            }
        }
    }
}
