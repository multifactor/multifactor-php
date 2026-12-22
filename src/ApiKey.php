<?php

declare(strict_types=1);

namespace Multifactor;

/**
 * An API key as the SDK holds it. Every call sends `mf_<id>.<sent half>` and
 * nothing more: the kept half never leaves the developer's server, and a whole key is never sent.
 */
final class ApiKey
{
    private function __construct(
        /** The key's short id, safe to show. */
        public readonly string $id,
        /** What every call sends: `mf_<id>.<sent half>`. */
        public readonly string $sent,
        /** The half that is never sent, which opens the app's secret; null with the sent part only. */
        public readonly ?string $kept,
    ) {
    }

    /** Reads a key as given. The message never repeats the key. */
    public static function parse(string $value): self
    {
        $key = trim($value);
        if (preg_match('/^mf_([a-z2-7]{12})\.([A-Za-z0-9_-]{43})\.([A-Za-z0-9_-]{43})$/', $key, $whole)) {
            return new self($whole[1], "mf_{$whole[1]}.{$whole[2]}", $whole[3]);
        }
        if (preg_match('/^mf_([a-z2-7]{12})\.([A-Za-z0-9_-]{43})$/', $key, $part)) {
            return new self($part[1], "mf_{$part[1]}.{$part[2]}", null);
        }
        throw new \InvalidArgumentException("That is not a Multifactor API key. A key starts with mf_; copy it again from the console's API keys page.");
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['id' => $this->id];
    }
}
