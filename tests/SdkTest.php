<?php

declare(strict_types=1);

namespace Multifactor\Tests;

use Multifactor\Generated\MultifactorBase;
use Multifactor\Webhooks;
use Multifactor\WebhookVerificationException;
use PHPUnit\Framework\TestCase;

/** The package's own facts: no public-key code, Standard Webhooks' published vector, and the install line. */
final class SdkTest extends TestCase
{
    // PHP's public-key functions, and the usual packages that do the same.
    private const PUBLIC_KEY = '/\b(openssl_(pkey_\w+|sign|verify|seal|open|public_\w+|private_\w+|csr_\w+|x509_\w+|pkcs7_\w+|cms_\w+)|sodium_crypto_(sign|box|kx|scalarmult)\w*)\s*\(|phpseclib|Lcobucci|Firebase\\\\JWT|ParagonIE\\\\Halite/';
    // A secret-named value compared with == or === against anything but a literal.
    private const PLAIN = '/\$(\w*(?:secret|mac|signature|token|key|half|fingerprint|verifier)\w*)(?:\[[^\]]*\])?\s*(?>(?:===?|!==?)\s*)(?![\'"\d]|null\b|true\b|false\b)/i';

    /** @return list<string> */
    private static function plainComparisons(string $source): array
    {
        preg_match_all(self::PLAIN, $source, $matches);
        return array_values(array_filter($matches[1], static fn (string $name): bool => !preg_match('/(version|id|ids|length|bytes|name|kind|count)$/i', $name)));
    }

    public function testTheCheckFindsAPlantedUseAndComparison(): void
    {
        self::assertMatchesRegularExpression(self::PUBLIC_KEY, '$key = openssl_pkey_new([]);');
        self::assertMatchesRegularExpression(self::PUBLIC_KEY, 'sodium_crypto_sign_detached($m, $k);');
        self::assertCount(1, self::plainComparisons('if ($expectedMac === $mac) {'));
        self::assertCount(0, self::plainComparisons('if ($secretVersion !== $currentVersion) {'));
        self::assertCount(0, self::plainComparisons('if ($key === null) {'));
    }

    public function testNoFileUsesAPublicKeyFunctionOrComparesASecretPlainly(): void
    {
        $sources = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__ . '/../src'));
        $seen = 0;
        foreach ($sources as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $seen++;
            $source = (string) file_get_contents($file->getPathname());
            self::assertDoesNotMatchRegularExpression(self::PUBLIC_KEY, $source, $file->getPathname());
            self::assertSame([], self::plainComparisons($source), $file->getPathname());
        }
        self::assertGreaterThan(0, $seen);
    }

    public function testStandardWebhooksPublishedVector(): void
    {
        $vectors = json_decode((string) file_get_contents(__DIR__ . '/../../standard-webhooks-vectors.json'), true)['vectors'];
        foreach ($vectors as $v) {
            $at = (int) $v['timestamp'];
            $headers = ['Webhook-Id' => $v['id'], 'Webhook-Timestamp' => $v['timestamp'], 'Webhook-Signature' => $v['signature']];
            self::assertSame(json_decode($v['body'], true), Webhooks::verify($v['body'], $headers, $v['secret'], $at + 10));
            Webhooks::verify($v['body'], $headers, $v['secret'], $at + 300);
            foreach ([[$v['body'], $v['secret'], $at + 301, 'too_old'], [$v['body'], $v['secret'], $at - 301, 'too_old'], [$v['body'] . ' ', $v['secret'], $at, 'mismatch'], [$v['body'], 'whsec_' . str_repeat('A', 32), $at, 'mismatch']] as [$body, $secret, $now, $code]) {
                try {
                    Webhooks::verify($body, $headers, $secret, $now);
                    self::fail("accepted, wanted {$code}");
                } catch (WebhookVerificationException $error) {
                    self::assertSame($code, $error->errorCode);
                }
            }
        }
        $this->expectException(WebhookVerificationException::class);
        Webhooks::verify('{}', [], 'whsec_x');
    }

    public function testThePackage(): void
    {
        self::assertSame('composer require multifactor/multifactor', explode("\n", (string) file_get_contents(__DIR__ . '/../README.md'))[0]);
        $composer = json_decode((string) file_get_contents(__DIR__ . '/../composer.json'), true);
        self::assertSame('multifactor/multifactor', $composer['name']);
        self::assertSame('MIT', $composer['license']);
        self::assertStringContainsString('composer require multifactor/multifactor', $composer['description']);
        self::assertSame('>=8.2', $composer['require']['php']);
        self::assertSame(trim((string) file_get_contents(__DIR__ . '/../../VERSION')), MultifactorBase::VERSION);
    }
}
