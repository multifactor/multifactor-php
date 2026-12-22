composer require multifactor/multifactor

# Multifactor for PHP

People share their online accounts with your app through Multifactor, and your AI agent uses them in short sessions, without ever seeing a password. This package is the SDK for PHP, `multifactor/multifactor`.

It supports PHP 8.2, 8.3, 8.4, 8.5, and 8.6: every version that PHP's makers still support. Its cryptography is PHP's own `openssl_encrypt`, `hash_hkdf`, `hash_hmac`, and `hash_equals`; it calls the API with Guzzle.

## Your key

The SDK reads your app's API key from `MULTIFACTOR_API_KEY`, or takes it as `new Multifactor($apiKey)`. It sends only the key's first half; the second half stays on your server.

## Ask someone to share an account

```php
use Multifactor\Multifactor;

$multifactor = new Multifactor();

// On your server: a portal for one person, and the half your page hands the window.
$portal = $multifactor->portals->create(['services' => ['amazon.com'], 'access' => 'full']);
echo $portal['id'], ' ', $portal['page_half'];
```

## Start a session

```php
$session = $multifactor->sessions->start(['account' => 'acc_Q3mZ8vT1sB6n']);

// A browser tool sets the session's cookie on its host, then opens its address.
$cookie = $session->cookie(); // __Host-plx-session-sync-key, for $session->host()
// When the agent is done:
$session->end();
```

A tool that keeps no cookies sends `$session->header()` with every request; a tool that can only open an address and type opens `$session->address()` and types `$session->key()`. A session is one visit, by one browser: if the address refuses your browser, `$session->endIfClaimed()` ends it and throws `SessionClaimedException` with the IP address and the browser of whoever opened it first. It lasts an hour unless you ask for longer, and 24 hours at most.

## Every call

Every call of the API is a method, by resource: `services`, `portals`, `accounts`, `sessions`, `webhookEndpoints`, `webhookDeliveries`, `events`, and `usage`. Answers are arrays, keyed as the API names them. Long lists come a page at a time; `foreach` reads them all:

```php
foreach ($multifactor->accounts->list() as $account) {
    echo $account['id'], ' ', $account['status'], "\n";
}
```

Every call that makes something carries a retry key; pass `idempotencyKey:` to choose it. Every error the API answers is a `MultifactorException` with its `errorCode`, its sentence, and its `docsUrl`.

## Check a webhook

```php
use Multifactor\Webhooks;

$event = Webhooks::verify(file_get_contents('php://input'), getallheaders(), 'whsec_...');
```

It refuses a delivery whose signature does not match, or that is more than five minutes old.

## More

The docs: https://multifactor.com/docs. The API's address is `https://api.multifactor.com/v1`; set `MULTIFACTOR_API_URL` to call another.

MIT licence.
