<?php

declare(strict_types=1);

namespace Multifactor;

use Multifactor\Generated\AccountsResource;

/**
 * The app's secret: our API hands each key its locked copy of every version, and
 * the SDK opens one with the key's kept half, which never leaves this process. It is kept in
 * memory only.
 *
 * @internal
 */
final class AppSecrets
{
    /** @var array<string, mixed>|null */
    private ?array $locks = null;
    /** @var array<int, string> */
    private array $opened = [];

    public function __construct(private readonly ApiClient $api, private readonly AccountsResource $accounts)
    {
    }

    public function forget(): void
    {
        $this->locks = null;
        $this->opened = [];
    }

    /** @return array<string, mixed> */
    public function read(bool $again = false): array
    {
        if ($this->locks === null || $again) {
            $this->locks = $this->accounts->secretLocks();
        }
        return $this->locks;
    }

    /** @return array{0: string, 1: int, 2: string} the app's id, its current version, and that version's secret */
    public function current(): array
    {
        $locks = $this->read();
        return [$locks['app'], (int) $locks['secret_version'], $this->version((int) $locks['secret_version'])];
    }

    public function version(int $version): string
    {
        if (isset($this->opened[$version])) {
            return $this->opened[$version];
        }
        $kept = $this->api->key->kept;
        if ($kept === null) {
            throw new \LogicException("This call needs the whole API key, with its kept half: the SDK uses that half to open the app's secret, and never sends it.");
        }
        $find = static fn (array $locks): ?array => array_values(array_filter($locks['locks'], static fn (array $lock): bool => $lock['version'] === $version))[0] ?? null;
        $locks = $this->read();
        $entry = $find($locks);
        if ($entry === null) {
            // A version made since the locks were read: read them once more.
            $locks = $this->read(true);
            $entry = $find($locks);
        }
        if ($entry === null) {
            throw new CryptoException('malformed', "This key holds no lock for version {$version} of the app's secret.");
        }
        return $this->opened[$version] = Crypto::openAppSecret($locks['app'], $locks['key'], $kept, $entry['lock']);
    }
}
