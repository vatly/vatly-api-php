# Upgrading to 1.0

This lists what to change when you upgrade from v0.1.0-alpha.38 or earlier. Each item links to the release that changed it; the CHANGELOG has before/after code. From 1.0, minor and patch releases don't break code that uses the public API; see "Backward compatibility" in [docs/README.md](docs/README.md#backward-compatibility).

## Requirements

- **PHP 8.1 or later** ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- **A vatly-fluent-php, vatly-laravel or plugin release that allows `vatly/vatly-api-php` `^1.0`**, if you use one. Current releases require `^0.1.0-alpha.45` and stay on alpha.46 until their next release; alpha.46 behaves the same as 1.0.0.
- **The `ctype` extension** ([alpha.46](CHANGELOG.md#v010-alpha46---2026-12-09)).

## Client

- Remove calls to `setApiVersion()` and `performHttpCallToFullUrl()`. Use the endpoints; `performHttpCall()` is `@internal` ([alpha.39](CHANGELOG.md#v010-alpha39), [alpha.46](CHANGELOG.md#v010-alpha46---2026-12-09)).
- With the idempotency key generator cleared, a mutation that may have reached Vatly throws instead of being resent ([alpha.46](CHANGELOG.md#v010-alpha46---2026-12-09)).
- A key set with `setIdempotencyKey()` is used up by the next mutation even when it fails; set it again to retry ([alpha.46](CHANGELOG.md#v010-alpha46---2026-12-09)).
- A custom HTTP client implements `send()` and `versionString()`. To support debugging, it also implements `DebuggableHttpClientInterface`; drop `supportsDebugging()` ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- A `CurlHttpClient` subclass that overrides `parseResponseBody()` takes the response headers as its third argument ([alpha.39](CHANGELOG.md#v010-alpha39)).

## Errors

- Read `getStatusCode()`, `getErrors()` or `getDetails()` instead of parsing exception messages. Messages are now the API's own message ([alpha.39](CHANGELOG.md#v010-alpha39)).
- Catch the subclasses if useful: `ValidationException` (422), `RateLimitException` (429), `ServiceUnavailableException` (503) and others all extend `ApiException`. `VatlyException` covers everything this package throws ([alpha.39](CHANGELOG.md#v010-alpha39), [alpha.43](CHANGELOG.md#v010-alpha43---2026-12-03)).

## Endpoints

- Rename `filters:` to `options:` if you pass it by name. It accepts only `idempotencyKey` ([alpha.40](CHANGELOG.md#v010-alpha40)).
- `subscriptions->cancel($id, ['immediately' => true])` becomes `cancel($id, immediately: true)` and returns nothing ([alpha.40](CHANGELOG.md#v010-alpha40)).
- `subscriptions->resume($id)` and `orders->requestAddressUpdateLink($id)` no longer take a `$data` array ([alpha.40](CHANGELOG.md#v010-alpha40)).
- A subclass that overrides an endpoint method needs its narrower return type, such as `Checkout` instead of `?BaseResource` ([alpha.40](CHANGELOG.md#v010-alpha40)), and `CustomerCollection` for `listByEmail()` ([alpha.46](CHANGELOG.md#v010-alpha46---2026-12-09)).

## Resources and types

- Read `metadata` as an array: `$refund->metadata['ticketId']` ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- Read `WebhookEvent->object` as an array ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- `pendingUpdates` is a `PendingOneOffProductUpdate` or `PendingSubscriptionPlanUpdate`; an unchanged field is `null` ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- Read fields the SDK doesn't declare from `getRawPayload()`; they are no longer set on the resource ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- Don't assign to `Money`, `Address` or other value objects; they are read-only ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- Read `country` instead of `Address::$countryCode`, and iterate a page instead of reading `$page->data`; both are removed ([alpha.46](CHANGELOG.md#v010-alpha46---2026-12-09)).
- `Money::toCents()` throws for currencies without two decimals and for values with more decimals. Use `toMinorUnits()` for any currency ([alpha.45](CHANGELOG.md#v010-alpha45---2026-12-04)).

## Webhooks

- Handle events the SDK doesn't type yet by matching on `WebhookEventInterface` and `getEventName()`, not on `UnsupportedWebhookReceived` ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
- Build events with `WebhookEventFactory`; their constructors are `@internal` ([alpha.40](CHANGELOG.md#v010-alpha40)).

## Deploying

- Flush caches and drain queues that hold serialized SDK objects from before alpha.44 ([alpha.44](CHANGELOG.md#v010-alpha44---2026-12-04)).
