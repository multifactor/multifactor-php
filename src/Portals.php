<?php

declare(strict_types=1);

namespace Multifactor;

use Multifactor\Generated\PortalsResource;

/** The portal calls; `create` makes a portal with its halves. */
final class Portals extends PortalsResource
{
    private const FILLED = ['n', 'api_half', 'page_half', 'secret_version'];

    public function __construct(ApiClient $api, private readonly AppSecrets $secrets)
    {
        parent::__construct($api);
    }

    /**
     * Make a portal: the SDK picks its n, derives its two halves from the app's current secret,
     * and sends our API its half (both, for a phone portal). The answer carries `page_half` for
     * the developer's page to hand the window; a phone portal has none.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function create(array $body, ?string $idempotencyKey = null)
    {
        $given = array_diff_key($body, array_flip(self::FILLED));
        $phone = ($given['form'] ?? null) === 'phone';
        for ($attempt = 0; ; $attempt++) {
            [, $version, $secret] = $this->secrets->current();
            $n = Crypto::newPortalSalt();
            $halves = Crypto::portalHalves($secret, $n);
            $sent = $given + ['n' => $n, 'api_half' => $halves['api_half'], 'secret_version' => $version];
            if ($phone) {
                $sent['page_half'] = $halves['page_half'];
            }
            try {
                // A new body is a new call: it carries a retry key of its own.
                $portal = parent::create($sent, $attempt === 0 ? $idempotencyKey : null);
                return $portal + ['page_half' => $phone ? null : $halves['page_half']];
            } catch (MultifactorException $error) {
                if ($attempt > 0 || $error->errorCode !== 'secret_replaced') {
                    throw $error;
                }
                $this->secrets->forget();
            }
        }
    }
}
