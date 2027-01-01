# Changelog

All notable changes to `vatly-api-php` will be documented in this file.

## Unreleased

### Docs

- `renewedUntil` is described as the end of the last paid billing period. Vatly now sets it from a subscription's start unless it has a trial, instead of leaving it `null` until the first paid renewal. An immediate change of interval or billing date clears it until the next paid renewal.
- `openapi.yaml` matches docs.vatly.com/openapi.yaml. No code change. Besides `renewedUntil`, the spec now says:
  - `Money` values can be negative on credit note orders; a refund request amount cannot.
  - A grace period ends at `nextRenewalAt` at the time of canceling, or at `trialUntil` during a trial.
  - Customers have `newsletterConsent`, and the `customer.newsletter_consent_given` and `order.chargeback_completed` webhooks exist. The SDK does not type these yet: it ignores the field and delivers those events as `UnsupportedWebhookReceived`.

## v1.0.0 - 2026-12-18

The first stable release. It behaves the same as v0.1.0-alpha.46; from here on, minor and patch releases don't break code that uses the public API. To upgrade from an alpha, follow [UPGRADE-1.0.md](UPGRADE-1.0.md).

### Docs

- Installation needs no alpha stability settings: `composer require vatly/vatly-api-php:^1.0`.
- The backward-compatibility policy says what a custom `HttpClientInterface` must return and throw, and that a minor release may raise the minimum PHP version.
- The constructors of response value objects, such as `Address` and `PendingSubscriptionPlanUpdate`, are `@internal`: the SDK builds them from API responses.

## v0.1.0-alpha.46 - 2026-12-09

### Upgrading

- **`Address::$countryCode` is removed.** The API never sends it, so it was always `''`. Read `country`:
  ```php
  // Before
  $code = $subscription->billingAddress->countryCode;
  // After
  $code = $subscription->billingAddress->country;
  ```
  The constructor arguments after `region` move up one place, so code that builds an `Address` itself should pass named arguments.
- **`BaseResourcePage::$data` is removed.** It was never filled, so reading it threw an `Error`. Iterate the page itself:
  ```php
  // Before
  foreach ($orders->data as $order) { /* ... */ }
  // After
  foreach ($orders as $order) { /* ... */ }
  ```
- **`ext-ctype` is required.** The SDK already called `ctype_digit()` to read webhook signatures and `Retry-After` headers; without the extension those calls failed. Composer and `CompatibilityChecker` now check for it. Almost every PHP build includes it.
- **`customers->listByEmail()` is declared to return `CustomerCollection`**, which it already returned. Only a subclass that overrides it needs the narrower return type:
  ```php
  // Before
  public function listByEmail(string $email, array $parameters = []): BaseResourcePage
  // After
  public function listByEmail(string $email, array $parameters = []): CustomerCollection
  ```
- **A mutation without an `Idempotency-Key` is no longer resent when it may have reached Vatly.** When the connection closed before Vatly answered, or the request timed out after connecting, the SDK retried it as if it never arrived. A `GET`, or a mutation with a key (the default), is still retried. With the key generator cleared, such a request now throws `ApiException` instead of possibly running twice; check its outcome before retrying it yourself.
- **A key set with `setIdempotencyKey()` is used up by the next mutation, also when it fails.** It used to stay set after a failed request and go out with the next, unrelated mutation. To retry a failed mutation under the same key, set it again:
  ```php
  // Before: the key stayed set after a failure
  $vatly->setIdempotencyKey('refund-order-123');
  try { $vatly->orderRefunds->createForOrderId($orderId, $data); } catch (ApiException $e) { /* retry */ }
  // After: set it again before retrying
  $vatly->setIdempotencyKey('refund-order-123');
  $vatly->orderRefunds->createForOrderId($orderId, $data);
  ```
- `performHttpCall()` is `@internal`. Use the endpoints instead.

### Added

- **`customerOrders->pageForCustomerId()`** and **`Customer::orders()`** list one customer's orders, newest first (`GET /v1/customers/{customerId}/orders`).
- **`SubscriptionUpdated->reason`** says why a `subscription.updated` webhook was sent: `renewed`, `updated_immediately` or `updated_on_renewal` (`Vatly\API\Types\SubscriptionUpdateReason`).
- **`CancellationReason::SUBSCRIPTION_CANCELED`**: an unstarted renewal order is canceled with this reason when every subscription it would bill has ended.
- **`Vatly\API\Exceptions\InvalidArgumentException`** for arguments the SDK refuses before sending a request, such as an order ID with the wrong prefix or a webhook payload that is not valid JSON. It extends PHP's `InvalidArgumentException` and implements `VatlyException`, so existing catches keep working and `catch (VatlyException $e)` now covers them too.

### Fixed

- **An idempotency key set with `setIdempotencyKey()` survives a `GET`.** Any request cleared it, so a `GET` between setting the key and the mutation sent the mutation with a generated key instead.
- **Pages after the first have typed links.** `next()` and `previous()` returned pages whose `links` was a raw `stdClass` instead of `PaginationLinks`.

### Docs

- Checkouts: `products[].discounts`, a discount on one product, with how it combines with the checkout's own `discounts`. `billingAddress` no longer lists `email`, which the API doesn't accept and will reject.
- Idempotency: `DELETE` requests carry an `Idempotency-Key` too, and a dropped connection resends only a `GET` or a request with a key.
- `subscription.updated` is also sent when a renewal payment is confirmed or a scheduled change takes effect, not only for an immediate change.
- `taxBehavior` can be changed with an update until the product or plan is first sold; it is not fixed at creation.
- The requirements list every extension the SDK needs.
- `openapi.yaml` is synced with the production spec.

## v0.1.0-alpha.45 - 2026-12-04

### Upgrading

- **`Money::toCents()` throws instead of returning a wrong number.** It used to assume two decimals for every currency: it dropped extra decimals (`"17.355"` became `1735`) and multiplied amounts in other currencies by 100 (`"100"` JPY became `10000`). It now throws a `MoneyConversionException` in those cases. EUR and USD amounts the API sends today convert exactly as before. To convert any currency, use the new `toMinorUnits()`:
  ```php
  // Before
  $cents = $order->total->toCents();
  // After, if you may receive currencies without two decimals
  $minorUnits = $order->total->toMinorUnits();
  ```

### Added

- **`Money::toMinorUnits()`** converts to the currency's own minor units, using its number of decimals from ICU: `"17.35"` EUR is `1735`, `"100"` JPY is `100`, `"1.250"` KWD is `1250`. Trailing zeros are fine; any other extra decimal throws `MoneyConversionException`, which implements `VatlyException`.
- **`UPGRADE-1.0.md`** lists every change to make when upgrading from v0.1.0-alpha.38 or earlier.
- CI checks every pull request for backward-incompatible changes to the public API (Roave BC check).

### Fixed

- **A connect timeout is retried after 1, 2, 3, 4 and 5 seconds**, as intended. The delay was in microseconds, so all five retries ran within milliseconds.

### Docs

- The CHANGELOG has its own sections for v0.1.0-alpha.17 to alpha.22 (their entries were listed under alpha.23) and for alpha.24 to alpha.28 (missing).

## v0.1.0-alpha.44 - 2026-12-04

### Upgrading

- **PHP 8.1 or later is required.** PHP 8.0 is no longer supported; CI now covers 8.1 to 8.5.
- **`metadata` is an array on every resource**: `Checkout`, `Customer`, `Order` and `Refund` return `array<array-key, string>|null` (PHP turns a numeric key such as `"0"` into an integer key), the same as the webhook events already did. It was a `stdClass`.
  ```php
  // Before
  $refund->metadata->ticketId;
  // After
  $refund->metadata['ticketId'];
  ```
- **`pendingUpdates` is typed**: `OneOffProduct->pendingUpdates` is a `PendingOneOffProductUpdate` and `SubscriptionPlan->pendingUpdates` a `PendingSubscriptionPlanUpdate`, instead of a `stdClass`. Reading fields works as before (`$plan->pendingUpdates->interval`, `->basePrice->value`); a field that is not changing is `null` instead of missing. `isset()` still works; replace `property_exists()` checks with `isset()` or `!== null`. Iterating or serializing the object now yields every field, with `null` for the unchanged ones, so filter out `null` values if you only want the changes.
- **`WebhookEvent->object` is an array**, the decoded JSON, matching `WebhookReceived::$object`. It was a `stdClass`.
  ```php
  // Before
  $event->object->status;
  // After
  $event->object['status'];
  ```
- **Resources only set the properties they declare.** A field the SDK doesn't declare yet is no longer added to the resource as an untyped property; read it from the new `getRawPayload()`, which returns the JSON exactly as the API sent it. Links the SDK doesn't declare are likewise only in the raw payload.
  ```php
  // Before
  $order->someNewField;
  // After
  $order->getRawPayload()['someNewField'] ?? null;
  ```
- **Webhook events implement `WebhookEventInterface`**, with `getEventName()` and `getRawPayload()` (the webhook as sent, with the resource under `object`). `WebhookEventFactory::createFromWebhook()` now declares that return type. To handle an event the SDK doesn't type yet, match on the interface and its name instead of on `UnsupportedWebhookReceived`, which a later release may replace with a dedicated class:
  ```php
  // Before
  if ($event instanceof UnsupportedWebhookReceived && $event->eventName === 'refund.created') {
      $refund = $event->object;
  }
  // After
  if ($event instanceof WebhookEventInterface && $event->getEventName() === 'refund.created') {
      $refund = $event->getRawPayload()['object'];
  }
  ```
- **Debugging moved out of `HttpClientInterface`.** A custom HTTP client implements `send()` and `versionString()` only; to support `enableDebugging()`, it also implements the new `DebuggableHttpClientInterface`. `supportsDebugging()` is gone: implementing that interface is the signal. The built-in cURL client has no debugging mode, as before.
  ```php
  // Before
  class MyClient implements HttpClientInterface { /* ..., supportsDebugging(), enableDebugging(), disableDebugging() */ }
  // After
  class MyClient implements HttpClientInterface, DebuggableHttpClientInterface { /* ..., enableDebugging(), disableDebugging() */ }
  ```
- **Value objects and webhook event DTOs are read-only.** `Money`, `Address`, `Link`, `Mandate`, the tax summary types, `Discount`, `OrderLineData`, `OrderLineRelatedResources`, `PortalSession`, `ScheduledSubscriptionUpdate`, `WebhookPayload` and every webhook event now use `readonly` properties. Assigning to them throws an `Error`; build a new object instead. `Address` now takes its fields as (optional, named) constructor arguments. Read-only is shallow: you cannot change an array a DTO holds, but an object it holds, such as `WebhookPayload->object` or a refund event's `lines`, can still be changed.
- **Clear cached or queued SDK objects when you deploy.** A resource, webhook event or value object serialized (for example by a cache or a queued job) with an earlier version can fail to unserialize, because `metadata`, `pendingUpdates` and `WebhookEvent->object` changed type. Flush such caches and drain queues holding them before upgrading, or fetch fresh copies from the API.

### Fixed

- **`Subscription->startedAt` is nullable.** The API sends `null` before a subscription has started, which made hydration throw a `TypeError`.
- **A `metadata` array is always sent as a JSON object.** An empty array, or one with keys `0`, `1`, …, such as metadata read back from a resource, was sent as a JSON array, which the API spec does not allow. `null` is still sent as `null`.

## v0.1.0-alpha.43 - 2026-12-03

### Added

- **Refund lines say which order line and product they reverse.** `RefundLine` has `originalOrderLineId`, `productType` and `productId` (all nullable).
- **`RefundCompleted`, `RefundFailed` and `RefundCanceled` carry `lines`**, a `RefundLineCollection`, as a new optional last argument. It is `null` when the payload has no `lines` key.
- **`ServiceUnavailableException`** for a `503`, which extends `ApiException`. Vatly answers it before processing the request, so retrying with the same idempotency key after `getRetryAfter()` seconds is safe.
- **`ApiException::getErrorCode()`** returns the error body's machine-readable `code`, such as `service_unavailable`, or `null`.
- `openapi.yaml` matches docs.vatly.com/openapi.yaml.

### Fixed

- **A link without a `type`, or in a shape the SDK doesn't know, no longer breaks hydration.** It threw a `TypeError` on every resource and webhook event. A link without a `type` now gets an empty `type`, and any other shape is kept as sent.

### Changed

- `openapi.yaml` matches docs.vatly.com/openapi.yaml: `DELETE /v1/subscriptions/{subscriptionId}` documents a repeated cancel as a `204` no-op, and its `422` as a validation error. No code change.

## v0.1.0-alpha.42 - 2026-12-01

### Fixed

- **Docs: `subscriptions->cancel()` returns nothing.** The subscriptions guide assigned its result to `$subscription` and read `status` from it, but the API answers `DELETE /v1/subscriptions/{id}` with `204 No Content` and `cancel()` has never returned the subscription (`null` before v0.1.0-alpha.40, `void` since). The guide now fetches the subscription with `get()` to read its new status, and shows `immediately: true` and `$subscription->cancel()`. No code change.

## v0.1.0-alpha.41 - 2026-11-30

### Added

- **Discounts.** `Order->discounts` and `OrderLine->discounts` hydrate as `Discount` objects (`id`, `description`, `discountType`, `percentage`, and `amount` as `Money`), with `DiscountType` constants for the known types. The `OrderPaid` and `OrderPaymentFailed` webhook events and `OrderLineData` carry them too. They are empty arrays when an order has no discount or a payload leaves the key out. Checkout `discounts` were already passed through; the docs now describe them.
- `openapi.yaml` matches docs.vatly.com/openapi.yaml, which adds checkout and order discounts.

## v0.1.0-alpha.40

### Upgrading

- **Upgrade vatly-fluent-php to v0.8.0-alpha.37 or later first.** Earlier versions pass `filters:` as a named argument, which this release renames to `$options`. Do not release this version before that fluent-php release is out.
- **Endpoint methods return the concrete resource**, such as `Checkout`, `Order` or `SubscriptionCollection`, instead of `BaseResource` or `?BaseResource`. Calling code keeps working; only subclasses that override these methods need the narrower return type.
- **`$filters` on create, update, archive and unarchive is now `$options`**, and it accepts only `idempotencyKey`. Any other key throws an `ApiException` before the request is sent. If you pass it by name, rename it:
  ```php
  // Before
  $vatly->checkouts->create($payload, filters: ['idempotencyKey' => $key]);
  // After
  $vatly->checkouts->create($payload, options: ['idempotencyKey' => $key]);
  ```
- **`subscriptions->cancel($id, ['immediately' => true])` is now `cancel($id, immediately: true)`**, and returns nothing (the API answers `204`). `$subscription->cancel()` changes the same way.
- **`subscriptions->resume($id)`, `orders->requestAddressUpdateLink($id)`** and their resource methods no longer take a `$data` array: the API ignores a body there. `resume()` returns `Subscription`, not `?BaseResource`.
- **`orderRefunds->cancelRefundForOrderId()` and `Refund->cancel()` return `void`** instead of `null`.
- **Renamed parameters** (only matters for named arguments): `createForOrder(Order $order, array $data, array $options = [])` (was `$array`) and `listForCustomer(Customer $customer)` (was `$customerId`).
- **`@internal` is not covered by semver**: `ResourceFactory`, `LinksResourceFactory`, `setResourcePath()`/`getResourcePath()`, `IdnEmail`, the `Webhooks\Concerns` traits, `CompatibilityChecker`, `FakeIdempotencyKeyGenerator`, and the webhook event constructors (build events with `WebhookEventFactory`). Extending the SDK's classes is not covered either; see "Backward compatibility" in `docs/README.md`.

### Fixed

- **`archive()` and `unarchive()` send `idempotencyKey` as the `Idempotency-Key` header.** They added it to the query string, so Vatly never saw it.

### Changed

- **The `User-Agent` names the Composer package:** `vatly/vatly-api-php/0.1.0-alpha.40` instead of `Vatly/0.1.0-alpha.39`, so a request can be traced to the exact package and version.
- The `User-Agent` names the cURL version in use, such as `curl/8.5.0`, instead of `Curl/*`.
- `addVersionString()` is documented as the way for packages and integrations built on this client to add their own `vendor/package/version` token to the `User-Agent`.

## v0.1.0-alpha.39

### Security

- **Exception messages no longer contain the request body.** An API error message used to end with `Request body: {...}`, which put customer emails, addresses and metadata into logs and into any UI that shows the message. The message is now the API's own `message`.
- **`setApiKey()` no longer repeats a rejected key** in its exception message.

### Added

- **Structured API errors.** `ApiException` now has `getStatusCode()` (`null` when no response arrived), `getErrors()` (a `422`'s messages per field), `getDetails()` (the error's `details` object), `getRetryAfter()` (seconds from the `Retry-After` header) and `getResponseBody()` (the raw body). `ApiException::fromResponse()` builds one from a status, body and headers, for custom HTTP clients.
- **An exception per error status**, all extending `ApiException`: `AuthenticationException` (401), `ForbiddenException` (403), `NotFoundException` (404), `ConflictException` (409), `ValidationException` (422) and `RateLimitException` (429). Other statuses still throw `ApiException`, so existing `catch (ApiException $e)` blocks keep working.
- **`Vatly\API\Exceptions\VatlyException`**, an interface that `ApiException` and `InvalidSignatureException` implement, to catch every exception from this package at once.

### Changed

- **Breaking: API error messages changed.** They were `Error 422 executing API call: <message>). Documentation: <url>. Request body: <json>`. They are now the API's `message` alone, such as `The email field is required.`, or `The Vatly API responded with HTTP status 502.` when the response has none. Code that parses the message should read `getStatusCode()`, `getErrors()` or `getDetails()` instead. The documentation link is still in `getResponseBody()`.
- **Breaking for `CurlHttpClient` subclasses:** the protected `parseResponseBody()` takes the response headers instead of the request body: `parseResponseBody(string $response, int $statusCode, array $responseHeaders = [])`.
- An error status with an empty body now throws the status's exception (for example `AuthenticationException` for an empty `401`) instead of `ApiException('No response body found.')`.

### Removed

- **Breaking: `VatlyApiClient::setApiVersion()`.** It never had an effect: every request went to `/v1` whatever it was given (#52). Remove the call. `getApiVersion()` stays and returns `v1`, the API version this client speaks; a new API version will come with a new major version of this package.
- **Breaking: the deprecated `VatlyApiClient::performHttpCallToFullUrl()`.** Use `performHttpCall()` with a path relative to the API version, such as `performHttpCall('GET', 'orders')`.

### Fixed

- The `User-Agent` names the real package version (`Vatly/0.1.0-alpha.39`) instead of `Vatly/0.0.1`.
- An error response with a `field` key no longer throws a `TypeError` (the field was passed to `Exception` as the previous exception).
- An error response without `message` no longer raises an "Undefined property" warning, and messages no longer end with a stray `)`.

## v0.1.0-alpha.38

### Security

- **Requests only go to the configured API endpoint.** `next()` and `previous()` on a page take only the path and query from the response's `links` href and send them to the endpoint configured on the client, so a link naming another host never receives the API key. A link outside `/v1/`, or with `.` or `..` segments, throws an `ApiException`.
- **`performHttpCallToFullUrl()` refuses URLs outside the configured endpoint** and throws an `ApiException` without sending. It is deprecated; use `performHttpCall()` with a path.
- **https only.** `setApiEndpoint()` throws an `ApiException` for any URL that is not https. Plain `http://` is allowed only for `localhost`, `127.0.0.1` and `[::1]`. The cURL client is limited to https as well, with the same localhost exception.
- **Path segments are URL-encoded with `rawurlencode()`**, including the parent IDs in nested paths (`orderRefunds`, `orderChargebacks`, `customerSubscriptions`) and the order ID that `Refund->cancel()` takes from the refund. An ID can no longer add path segments or a query string. Real Vatly IDs contain no reserved characters, so their URLs are unchanged.

## v0.1.0-alpha.37

### Added

- **`metadata` on refunds.** `Refund->metadata` holds the `metadata` sent when the refund was created (an object of string values, read as `$refund->metadata->ticketId`), or `null` when none was sent, including refunds created before Vatly stored refund metadata. The `RefundCompleted`, `RefundFailed` and `RefundCanceled` webhook DTOs carry it as `?array $metadata`. Additive: an optional last constructor argument defaulting to `null`, and a response or payload without the key still yields `null`.
- Refund requests (`createForOrderId()`, `createFullRefundForOrderId()`, `Order->refund()`, `Order->fullRefund()`) already passed `metadata` through; the docs now show it.

### Changed

- **`trialDays` below 1 is refused before sending.** `checkouts->create()` throws an `ApiException` naming the product (for example `products[0].trialDays must be at least 1`) when a product's `trialDays` is `0` or negative, instead of sending a request Vatly answers with `422`. Before Vatly's change, `0` started a trial that had already ended and skipped the charge at checkout. Omit `trialDays` or pass `null` for no trial. `trialDays` on a one-off product also returns `422` from Vatly now.
- **Synced `openapi.yaml`** with the published spec:
  - Request fields the spec marks nullable accept `null`, treated as omitted: checkout `metadata`, `products[].price` and `products[].trialDays`, customer `metadata`, refund `metadata`, and subscription update `anchor`.
  - Request `metadata` must be an object of string values, at most 50 keys, keys up to 40 characters and values up to 500 characters; anything else returns `422`.
  - `Refund.metadata` is a new response field, always present.
  - Refunds of an order that is not a sale (such as a payment-method authorization) return `422` with `details.orderType`, and such an order's `refundableSubtotal` is always zero.
  - 14 new checkout `locale` values: `cs`, `ca`, `da`, `el`, `fi`, `hu`, `is`, `lt`, `lv`, `nb`, `sk`, `sl`, `sv`, `tr` (Norwegian is served as `nb`).
  - New one-off product types: `digital_download`, `online_course` and `audiobook`.
  - New and changed subscription plans accept only `interval: month` or `year` with `intervalCount: 1`; existing plans keep their interval.
- Docblocks and docs pages describe the new locales, product types, plan intervals and metadata limits.

## v0.1.0-alpha.36

### Fixed

- **Webhooks are refused until a secret is configured.** `WebhookSignatureValidator::verify()` (and so `Webhook::parse()`) now throws `Vatly\API\Exceptions\WebhookSecretNotConfiguredException` when the webhook secret is empty or blank, instead of checking the signature against an empty key. `isValid()` returns `false`. The new exception extends `InvalidSignatureException`, so existing `catch` blocks keep refusing the request; constructors and method signatures are unchanged.
  - **Action needed:** if your integration passed an empty secret (for example from an unset environment variable), every webhook is now refused. Set the webhook signing secret from your Vatly dashboard. Answer `503` on `WebhookSecretNotConfiguredException` so Vatly retries deliveries until it is set.

## v0.1.0-alpha.35

### Fixed

- **`SubscriptionCanceledWithGracePeriod` no longer throws on a real delivery.** While the subscription is on its grace period, Vatly sends `endedAt: null`, and `fromWebhook()` passed that to `new DateTimeImmutable()`, which threw a `TypeError` for every grace-period cancellation. `endsAt` now reads `endedAt`, then `renewedUntil` (the paid-through date), then `nextRenewalAt`, then the delivery time.

## v0.1.0-alpha.34

### Added

- **`lines` on the `OrderPaymentFailed` webhook DTO**: an `OrderLineData[]` mapped from the payload exactly as on `OrderPaid`, so `$event->lines[0]->relatedResources?->subscriptionId` names the subscription whose payment failed without a follow-up `GetOrder`. The `order.payment_failed` payload already carried the lines; the DTO dropped them. Additive: an optional last constructor argument defaulting to `[]`, and a payload without a `lines` key still yields `[]`.

### Changed

- The `OrderPaymentFailed` docblock no longer says the event is enriched with a `GetOrder` call. Like `OrderPaid`, it is built from the signed payload.

## v0.1.0-alpha.33

### Added

- **`relatedResources` on order lines**: `OrderLine->relatedResources` and `OrderLineData->relatedResources` (on the `OrderPaid` webhook DTO's `lines`) are a nullable `Vatly\API\Types\OrderLineRelatedResources` with a `?string $subscriptionId`: the subscription the line belongs to, on initial signup, renewal and immediate-update lines alike. To find the subscription a paid checkout created, follow `Checkout->orderId` and read its lines.
  - `relatedResources` is `null` on historical lines, on lines unrelated to a subscription (such as one-off product lines), and when a payload leaves the key out.
  - On a signup line, `subscriptionId` is `null` while the subscription is not available yet. Retrieve the order again later to read it.
  - A subscription ID does not mean the subscription is active. Check its status before granting access.
  - Additive: `OrderLineData` gains an optional last constructor argument that defaults to `null`.

### Changed

- **Synced `openapi.yaml`** with the published spec. It adds `lines[].relatedResources` to orders, and `links.customerInvoice` (the credit note, `Link` or `null`) to the Refund and Chargeback schemas, which the SDK already supported since v0.1.0-alpha.32.
- `productType` and `productId` keep their meaning. The docs now say it correctly: an initial signup line references the plan (`subscription_plan`, a `subscription_plan_…` ID); renewal and immediate-update lines reference the subscription (`subscription`). Earlier docblocks said a subscription line always carried the subscription ID.
- `docs/Orders.md` documents the order line properties.

## v0.1.0-alpha.32

### Added

- **`customerInvoiceUrl` on the `OrderPaid` webhook DTO**: a nullable `?string` read from the order's `links.customerInvoice`, which the `order.paid` payload already carries. You no longer need a follow-up `GetOrder` to link a customer to their invoice. Additive: an optional constructor argument, last, defaulting to `null`.
- **`links->customerInvoice` on refunds and chargebacks**: `RefundLinks` and `ChargebackLinks` now declare `?Link $customerInvoice`. On a refund or chargeback it opens the **credit note** (the key matches the one on orders). `null` until the refund is processed or the chargeback is lost, and `null` when an older API response leaves the key out.
- **`customerInvoiceUrl` on the `RefundCompleted` webhook DTO**: the URL of the refund's credit note, from the refund's `links.customerInvoice`. Additive, defaults to `null`.
- These URLs are signed and expire after 72 hours; an expired link shows the customer a page to request a new one. Store them if useful, but do not treat them as permanent.

### Fixed

- `OrderLinks::$customerInvoice` now defaults to `null`, so reading it no longer throws when a response leaves the key out.

## v0.1.0-alpha.31

### Added

- **`Order->cancellationReason`**: nullable string explaining why an order was canceled. `payment_failure` when payment recovery for the unpaid order was exhausted, otherwise `null`. Always `null` unless the order's `status` is `canceled`, and `null` for orders canceled before the API exposed this field. Compare against `Vatly\API\Types\CancellationReason::PAYMENT_FAILURE`.
- **`cancellationReason` on the `OrderCanceled` webhook DTO**: a nullable `?string`, read straight from the delivery's `object`. Additive: it is an optional constructor argument that defaults to `null`.
- **`orderId` on the refund webhook DTOs**: `RefundCompleted`, `RefundFailed`, and `RefundCanceled` now expose `orderId` (`?string`): the credit order Vatly creates from a refund, whose `customerInvoice` is the credit note. It is hydrated from the signed refund payload like every other field (the id is already present there), so a consumer stamping the credit note can reach it with a single `GetOrder` instead of first re-fetching the refund with `GetRefund`. `null` until a credit order has materialized.

### Changed

- **`testHelpers->simulateOrderPayment()` and `testHelpers->fastForwardSubscriptionRenewal()` now return typed resources**: the hydrated `Vatly\API\Resources\Order` and `Vatly\API\Resources\Subscription` instead of a raw `?object`, matching the `200` responses. **Breaking** if you type-hint the old return, or mock these methods with a plain object or `null`. Reading properties such as `$order->id` keeps working.
- **Synced `openapi.yaml`** with the published spec: adds the `simulate-payment` path, the `SimulateOrderPaymentRequest` and `EurMoney` schemas, `CreateCheckoutRequest.billingAddress`, `UpdateSubscriptionRequest.prorationCharge`, the `requires_amount_review` chargeback status, and `reason` on `WebhookEvent` and `WebhookDelivery`. Prices you set on products and plans are `EurMoney` (EUR only).
- `docs/Checkouts.md` now documents the `billingAddress` prefill.

### Fixed

- **`orderRefunds->createFullRefundForOrderId()` no longer changes the path of later calls.** It left `/full` on the shared endpoint, so every later `orderRefunds` call on the same client went to the wrong URL: a partial refund was sent to `/orders/{id}/refunds/full`, and a second full refund to `/refunds/full/full`. `Order::fullRefund()` was affected too. Long-lived clients, such as queue workers, are the ones that could hit this.
- **`subscriptions->listForCustomerId()` and `listForCustomer()` now return only that customer's subscriptions.** They called `GET /subscriptions` with a `customer_id` parameter the API does not support, so the response held every subscription for the API token's storefront and mode. They now call `GET /customers/{customerId}/subscriptions`. If you worked around this by filtering the result yourself, that filter is no longer needed.
- `docs/Orders.md` now matches the Order resource and the API: the statuses are `created`, `pending`, `paid`, `canceled` and `expired`, the helpers are `isCreated()`, `isPaid()`, `isPending()`, `isCanceled()` and `isExpired()` plus the reversal helpers (there is no `failed` status or `isFailed()`), and the properties and examples use the real fields (`total` and `subtotal` as `Money`, no `amount`, `currency`, `taxAmount`, `paidAt`, `checkoutId` or `subscriptionId`).
- Corrected the code samples and reference tables in `docs/`, which called methods the SDK does not have:
  - The list samples for checkouts, customers, subscriptions, refunds and chargebacks now call `page()`. There is no `list()` method, and `limit` and `startingAfter` are positional arguments, not an array. `endingBefore` is documented too.
  - `docs/Refunds.md` now uses `orderRefunds->createForOrderId()` and `createFullRefundForOrderId()` (there is no `refunds->create()`), the `items` request body, the real properties and statuses, and documents canceling a refund. The status helpers it listed do not exist.
  - The hosted checkout URL is read from `$checkout->links->checkoutUrl->href`. `getCheckoutUrl()` and `getOrderId()` do not exist.
  - Removed the `customerId` filter on the subscriptions list, which the API does not offer, in favor of `customerSubscriptions->pageForCustomerId()`.
  - `docs/Checkouts.md` and `docs/Chargebacks.md` no longer list `merchantId`, and the properties tables now include the fields the API returns. `docs/Chargebacks.md` also lists the dispute statuses.

## v0.1.0-alpha.30

### Added

- **`testHelpers->simulateOrderPayment($orderId, [...])`** (`POST /v1/test-helpers/orders/{orderId}/simulate-payment`) — settles or declines a test order's pending payment (a subscription renewal, or a subscription update made with `invoiceImmediately: true`) without advancing the billing cycle. Body: `paymentStatus` (`paid` or `failed`, required) and an optional `failureReason` for `failed`. Like a live payment it is asynchronous — the returned order is still awaiting payment; follow the `order.paid` / `order.payment_failed` webhooks for the outcome.
- **`reason` on the `WebhookEvent` resource** — nullable string explaining why an event fired. Always present; `null` for every event except `subscription.updated`, where it is `updated_immediately`, `updated_on_renewal`, or `renewed`.
- **`requires_amount_review` chargeback status** — documented as a possible `Chargeback->status` value (the provider's disputed amount exceeds the original order, so completion is held pending review). `status` remains a plain string, so the value already flows through unchanged.

## v0.1.0-alpha.29

### Added

- **`enabledEvents` on webhook endpoints** — the `WebhookEndpoint` resource now exposes `enabledEvents` (`string[]`, the endpoint's persisted subscription set; hydrated on every read). `webhookEndpoints->create([...])` accepts an optional `enabledEvents`: omit it and Vatly subscribes the endpoint to every event available at registration (not updated automatically afterwards), or send `[]` for a dormant endpoint. `webhookEndpoints->update($id, [...])` accepts an optional `enabledEvents` as a full-set replacement — omitting it preserves the current subscriptions, `[]` makes the endpoint dormant.
- **`Vatly\API\Types\WebhookSubscriptionEventName`** — a constant class of the 31 public event names that can be enabled for a webhook endpoint. `webhook.setup` is deliberately excluded: it is always sent when Vatly verifies an endpoint and cannot be subscribed to.
- **`cancellationReason` on the remaining cancel webhook DTOs** — `SubscriptionCanceledImmediately` and `SubscriptionCanceledWithGracePeriod` now expose a nullable `cancellationReason` (`?string`), read straight from the delivery's `object['cancellationReason']` (`merchant_request` / `customer_request`, or `null` if absent). Brings them in line with `SubscriptionCanceledForNonpayment` so every cancellation reason flows through. Values are the `Vatly\API\Types\CancellationReason` constants.
- **`customers->createPortalSession($id, [...])`** (`POST /v1/customers/{customerId}/portal-sessions`) — creates a short-lived, single-use hosted customer portal link. Returns a `Vatly\API\Types\PortalSession` (`url`, `expiresAt`, `returnUrl`). Optional body: `returnUrl` (absolute HTTPS URL, max 2048 bytes). The link is credential-bearing — redirect the customer to `url`; do not cache or log it.
- **`Subscription->cancellationReason`** — nullable string (`payment_failure` / `merchant_request` / `customer_request`, or `null`) explaining why a subscription was canceled. New `Vatly\API\Types\CancellationReason` constant class.
- **`subscription.canceled_for_nonpayment` webhook event** — payment recovery was exhausted, so the subscription was canceled. New `WebhookEventName::SUBSCRIPTION_CANCELED_FOR_NONPAYMENT` constant and typed DTO `Vatly\API\Webhooks\Events\SubscriptionCanceledForNonpayment` (exposes `customerId`, `subscriptionId`, `endsAt`, `testmode`, and `cancellationReason`), wired into `WebhookEventFactory` and reported by `getSupportedEvents()` / `isSupported()`.

### Changed

- **Multiple webhook endpoints per mode.** A storefront may now register up to five webhook endpoints per mode (URLs unique within storefront + mode; a duplicate or sixth returns `422`), replacing the previous one-per-mode limit. Doc comments on `WebhookEndpointEndpoint`, `docs/WebhookEndpoints.md`, and the vendored `openapi.yaml` (webhook-endpoint paths + `WebhookEndpoint`/`CreateWebhookEndpointRequest`/`UpdateWebhookEndpointRequest` schemas, and the new `WebhookSubscriptionEventName` schema) were updated to match.

### Fixed

- **`ScheduledSubscriptionUpdate` now carries `effectiveAt`** — the next-renewal date a scheduled change applies (nullable ISO 8601 date-time), matching the spec where it is a required field of `scheduledUpdate`. It is hydrated on both the `subscription.update_scheduled` webhook and the REST `Subscription` resource.
- **`Subscription->scheduledUpdate` is now the typed `ScheduledSubscriptionUpdate`** (previously exposed as raw `\stdClass|null` so `effectiveAt` wasn't dropped). Both the REST resource and the webhook path (`SubscriptionUpdateScheduled`) hydrate the same typed class. Read `$subscription->scheduledUpdate->effectiveAt`, `->basePrice->value`, etc.

### Added

- **`oneOffProducts->create([...])`** (`POST /v1/one-off-products`). Body: `name` (3–255), `description`, `basePrice` (`['value' => '299.00', 'currency' => 'EUR']`), `productType` (`saas` or `ebook`). A product created with a `live_` token starts in `pending` status and must be approved by Vatly before use in checkouts; a `test_` token auto-approves it (`active`).
- **`subscriptionPlans->create([...])`** (`POST /v1/subscription-plans`). Body: `name` (3–255), `description`, `basePrice`, `productType` (`saas` only), `interval` (`day` is sandbox-only; live plans support `week`/`month`/`year`), `intervalCount` (≤ 365 days / 52 weeks / 12 months; ignored for `year`). Same `pending`/`active` approval behaviour as one-off products.
- **One-off product update/archive lifecycle**: `oneOffProducts->update($id, [...])` (`PATCH`), `oneOffProducts->archive($id)` (`POST .../archive`, `204`), and `oneOffProducts->unarchive($id)` (`DELETE .../archive`). Convenience methods `$product->update()`, `$product->archive()`, `$product->unarchive()`, and `$product->isArchived()` on the resource.
- **Subscription plan update/archive lifecycle**: `subscriptionPlans->update($id, [...])`, `subscriptionPlans->archive($id)`, and `subscriptionPlans->unarchive($id)`, plus the same convenience methods on the `SubscriptionPlan` resource.
- **`customers->listByEmail($email)`** — recover a customer id by email (`GET /v1/customers?email=...`); returns a (possibly empty) `CustomerCollection`.
- New fields on the `OneOffProduct` and `SubscriptionPlan` resources: `taxBehavior` (`exclusive`/`inclusive`), `productType`, `archivedAt`, `pendingUpdates`, `updateStatus`. `taxBehavior` is also accepted (optional, defaults to `exclusive`) on `create`.
- `Checkout` resource now exposes `locale`, and `checkouts->create([...])` accepts a `locale` (folded language: `en`, `de`, `fr`, `nl`, `es`, `it`, `pt`, `pl`).
- `Subscription` resource now exposes `scheduledUpdate` (the target values of a change scheduled for the next billing cycle; always present, `null` when none).
- `testHelpers->fastForwardSubscriptionRenewal($id, [...])` now accepts an optional body to force the renewal payment outcome (`paymentStatus`, `failureReason`).
- Ten new `WebhookEventName` constants for the product events: `one_off_product.update_submitted`/`update_approved`/`update_rejected`/`archived`/`unarchived` and the matching `subscription_plan.*`.
- **Typed webhook event DTOs for all ten product events** (`Vatly\API\Webhooks\Events\OneOffProduct*` and `SubscriptionPlan*`). `WebhookEventFactory` hydrates each event's `object` straight into the `OneOffProduct` / `SubscriptionPlan` resource (`$event->oneOffProduct` / `$event->subscriptionPlan`) with no follow-up API call, and each DTO exposes the resource id + `testmode` and a `VATLY_EVENT_NAME` constant. They are now reported by `getSupportedEvents()` / `isSupported()`.
- New type constant classes `Vatly\API\Types\TaxBehavior` and `Vatly\API\Types\UpdateStatus`.

### Changed

- Synced vendored `openapi.yaml` to the latest upstream spec (adds the one-off-product and subscription-plan create operations and their request schemas).
- Corrected `docs/SubscriptionPlans.md` property table to match the resource (`basePrice` as `Money`; statuses `active`/`pending`/`rejected`) — it previously documented non-existent `amount`/`currency`/`trialDays` fields.
- Product listings (`oneOffProducts->page()`, `subscriptionPlans->page()`) document the `includeArchived` filter.

## v0.1.0-alpha.28

### Added

- `SubscriptionCanceledImmediately` and `SubscriptionCanceledWithGracePeriod` expose `cancellationReason` (`merchant_request`, `customer_request` or `null`), read from the webhook payload, like `SubscriptionCanceledForNonpayment`.

## v0.1.0-alpha.27

### Added

- **Customer portal sessions.** `customers->createPortalSession($id, [...])` (`POST /v1/customers/{id}/portal-sessions`) returns a new `PortalSession`: a short-lived, single-use link to the hosted portal.
- **`Subscription->cancellationReason`** (nullable: `payment_failure`, `merchant_request` or `customer_request`), with a new `CancellationReason` constants class.
- **`subscription.canceled_for_nonpayment` webhook.** A `WebhookEventName` constant and the typed `SubscriptionCanceledForNonpayment` event, sent when payment recovery is exhausted and the subscription is canceled.

## v0.1.0-alpha.26

### Fixed

- **`Subscription->scheduledUpdate` is a typed `ScheduledSubscriptionUpdate`** (was a raw `stdClass`), which gains the nullable `effectiveAt`. The resource and the `subscription.update_scheduled` webhook now hydrate the same class.

## v0.1.0-alpha.25

### Added

- **Catalogue management** for one-off products and subscription plans: `update()` (reviewed before it applies, exposed as `pendingUpdates` and `updateStatus`), `archive()` and `unarchive()`, with matching resource methods; new `taxBehavior`, `productType` and `archivedAt` fields; `includeArchived` when listing.
- **Checkouts:** `locale` on create and on the `Checkout` resource.
- **Customers:** `customers->listByEmail()` to find a customer id.
- **Subscriptions:** `scheduledUpdate`, the change pending for the next cycle.
- **Test helpers:** `fastForwardSubscriptionRenewal()` accepts a forced payment outcome (`paymentStatus` and `failureReason`).
- **Webhooks:** typed events for the 10 catalogue events (`OneOffProductUpdateSubmitted` to `SubscriptionPlanUnarchived`), with `WebhookEventName` constants, mapped by `WebhookEventFactory`.

## v0.1.0-alpha.24

### Added

- **`oneOffProducts->create([...])`** (`POST /v1/one-off-products`) with `name`, `description`, `basePrice` and `productType` (`saas` or `ebook`).
- **`subscriptionPlans->create([...])`** (`POST /v1/subscription-plans`) with `name`, `description`, `basePrice`, `productType` (`saas`), `interval` and `intervalCount`.

Products created with a live key start as `pending` until Vatly approves them; with a test key they are `active` at once.

## v0.1.0-alpha.23

### Added

- **Customer `name`.** `Vatly\API\Resources\Customer` now exposes a nullable `public ?string $name` (identity field for communication — distinct from the billing name on invoices), and `customers->create([...])` accepts it.
- **`customers->update($id, [...])`** (`PATCH /v1/customers/{id}`). Updates a customer's identity fields — only `name` and `email`, both optional. Billing-address fields are not editable here. Also available on the resource as `$customer->update([...])`.
- **Webhook Endpoints resource (CRUD).** New `webhookEndpoints` accessor on `VatlyApiClient` with `page()`, `create()`, `get()`, `update()`, and `delete()`, backed by `Vatly\API\Resources\WebhookEndpoint` (`id` (`webhook_` prefix), `resource: "webhook_endpoint"`, `testmode`, `url`, `createdAt`, `links.self`) and `WebhookEndpointCollection`. There is at most one endpoint per mode. The signing `secret` is **write-only** (min 10 chars): sent on create/update, never returned. `delete()` returns no content (`204`).
- **Two new subscription webhook events.** `Vatly\API\Webhooks\Events\SubscriptionUpdated` (`subscription.updated` — an immediate plan/price/interval/quantity change; `object` is the subscription with its new values) and `Vatly\API\Webhooks\Events\SubscriptionUpdateScheduled` (`subscription.update_scheduled` — a change scheduled for the next cycle; the target values are exposed as a typed `Vatly\API\Types\ScheduledSubscriptionUpdate` from `object.scheduledUpdate`). New `WebhookEventName::SUBSCRIPTION_UPDATED` / `SUBSCRIPTION_UPDATE_SCHEDULED` constants; both are mapped by `WebhookEventFactory` and listed in `getSupportedEvents()`.

### Changed

- **Subscription update accepts `price`.** `subscriptions->update($id, [...])` now supports a `price` object (`['value' => '99.99', 'currency' => 'EUR']`) that must match the subscription's currency; combined with `subscriptionPlanId` it overrides the new plan's default price. `quantity` is the **new total** (not additive). At least one of `subscriptionPlanId`, `quantity`, or `price` is required. (The SDK passes the body through, so no signature change — see the updated `docs/Subscriptions.md`.)
- **Synced `openapi.yaml`** to the latest published spec (version 1.0): adds the `updateCustomer` (`PATCH /v1/customers/{id}`) and webhook-endpoints operations, the customer `name` field, the subscription-update `price` object, the `subscription.updated` / `subscription.update_scheduled` webhook events, and removes the deleted `simulate-failure` test-helper route. PSP-neutral wording throughout.

### Removed

- **The `simulate-failure` test helper.** `TestHelpersEndpoint::simulatePaymentFailure()` (and its tests) is removed — the upstream `POST /v1/test-helpers/mandated-payments/{transactionId}/simulate-failure` route was deleted upstream. The fast-forward-renewal helper is unchanged.

## v0.1.0-alpha.22

### Docs

- Documented the checkout `price` override on product items, fixed the `basePrice` property in `OneOffProducts.md`, and pointed the docs to https://docs.vatly.com/openapi.yaml as the source of truth for accepted fields. No code change.

## v0.1.0-alpha.21

### Added

- **`testmode` on every business event DTO.** All `Vatly\API\Webhooks\Events\*` order/subscription/refund/chargeback/checkout events now carry a `public bool $testmode`, populated from the source resource (`$resource->testmode` on the enriched path) or the webhook envelope (`$webhook->testmode` on the payload path). This mirrors the envelope events (`WebhookReceived`/`WebhookSetupReceived`/`UnsupportedWebhookReceived`), which already exposed it, and lets downstream consumers segregate test/live records and select the matching API key per record. **Breaking** — `testmode` is a required constructor parameter; all events are built via their `from*()` mappers, so no call-site change is needed unless you construct an event directly.

## v0.1.0-alpha.20

### Fixed

- Corrected renamed endpoint paths (`invoice-update-link`, `billing-update-link`). `OrderEndpoint::requestAddressUpdateLink()` now `POST`s to `/orders/{id}/invoice-update-link` (was `/request-address-update-link`), and `SubscriptionEndpoint::updateBilling()` now `POST`s to `/subscriptions/{id}/billing-update-link` (was a `PATCH` to `/update-billing`). The PHP method names are unchanged. Both previously hit dead paths.
- `Vatly\API\Resources\Links\OrderLinks::$customer` is now nullable (`?Link`). The stabilized v1 response contract now always includes the `customer` link on an order and sets it to `null` for orders with no associated customer (previously the field was omitted). Hydrating such an order into the non-nullable property threw a `TypeError`.

### Changed

- **Synced `openapi.yaml` to the latest published spec ("stabilize v1 response contract + fix OpenAPI inconsistencies").** Substantive changes: every operation gained a `default` → `UnexpectedError` response (a catch-all consolidating the previous `BadRequest` / `TooManyRequests` / `InternalServerError` responses, branching on status code with the `Retry-After` header on `429`); the `AddressUpdateLink` schema was renamed to `InvoiceUpdateLink`; and the `Checkout`/`Order`/`Refund`/`Chargeback` resources now always include their `customerId` / `orderId` / `order` / `customer` fields-and-links (set to `null` rather than omitted) and mark them `required`, with the `Order` `customer` link now `oneOf [Link, null]`. The rest is descriptive (the `order.customerInvoice` link is now `text/html`, `prod_`/`plan_` checkout-id examples became `one_off_product_`/`subscription_plan_`, and various example/description tidy-ups). See the `OrderLinks::$customer` entry under Fixed for the one matching SDK change.

## v0.1.0-alpha.19

### Added

- `Vatly\API\Webhooks\WebhookEventFactory` — turns a verified webhook into a typed `Vatly\API\Webhooks\Events\*` DTO entirely within api-php (verify → parse → map). Constructed with a single `VatlyApiClient` (`__construct(VatlyApiClient $apiClient)`); `createFromWebhook(WebhookReceived $webhook)` maps to the matching event, `fromPayload(WebhookPayload $payload)` adapts a parsed payload into a `WebhookReceived`, and `getSupportedEvents()` / `isSupported()` describe the surface. Because Vatly sends fat, HMAC-signed payloads (the `object` is byte-identical to the `GET /…/{id}` body), the factory builds every event from the signed payload — hydrating the matching api-php resource in memory for money/tax-bearing events via `ResourceFactory` — and makes **no follow-up API call**. This was previously owned by `vatly-fluent-php`; api-php is now the source of truth.

### Fixed

- Corrected stale docblocks on `Vatly\API\Webhooks\Events\OrderPaid` and `OrderChargebackReceived` that claimed the webhook event factory enriches the event via a follow-up `GetOrder` / `GetChargeback` API call. Events are now built from the signed webhook payload with no follow-up GET; the docblocks describe that flow.

## v0.1.0-alpha.18

### Changed

- **Webhook event DTO money fields are now `Vatly\API\Types\Money` instead of integer cents**, matching the rest of api-php (where API resources already expose money as `Money`). Affected fields: `OrderPaid`/`OrderPaymentFailed` `total` + `subtotal`; `RefundCompleted`/`RefundFailed`/`RefundCanceled` `total` + `subtotal`; `OrderChargebackReceived`/`OrderChargebackReversed` `total` + `subtotal` (now nullable `?Money`, defaulting to `null` on the sparse-webhook path); and `OrderLineData` `basePrice`/`total`/`subtotal`. Consumers read `$event->total->toCents()` for integer cents and `$event->total->currency` for the currency. `Money::toCents()` is unchanged. **Breaking.**
- **Dropped the now-redundant standalone `currency` field** from `OrderPaid`, `OrderPaymentFailed`, `RefundCompleted`, `RefundFailed`, and `RefundCanceled` — read `$event->total->currency` instead. The chargeback events (`OrderChargebackReceived`, `OrderChargebackReversed`) **keep** `currency`, since their `total` is nullable on the sparse-webhook path and can't reliably source it. **Breaking.**
- **Moved `OrderLineData` from `Vatly\API\Data\OrderLineData` to `Vatly\API\Types\OrderLineData`** (and removed the now-empty `Data\` namespace), so it sits alongside the other shared types. Update `use` statements accordingly. **Breaking.**
- **`CompatibilityChecker` hardened.** `MIN_PHP_VERSION` bumped from `7.4` to `8.0` to match composer's `php: ^8.0` constraint, and `checkCompatibility()` now verifies every required PHP extension (`bcmath`, `curl`, `intl`, `openssl`, `json`) instead of only `json` — notably `bcmath`, which `Money::toCents()` relies on. New `IncompatiblePlatformException` codes `INCOMPATIBLE_BCMATH_EXTENSION`, `INCOMPATIBLE_INTL_EXTENSION`, and `INCOMPATIBLE_OPENSSL_EXTENSION` cover the added checks.

## v0.1.0-alpha.17

### Added

- `Vatly\API\Webhooks\Events\WebhookSetupReceived` — typed event DTO for the `webhook.setup` verification call. Carries the webhook envelope (`id`, `resource`, `eventName`, `entityType`, `entityId`, `testmode`, `createdAt`, `object`); build it from a `WebhookReceived` via `WebhookSetupReceived::fromWebhook()`. Previously this event had no DTO and fell through to `UnsupportedWebhookReceived`.

### Changed

- **Renamed the `payment.failed` webhook event to `order.payment_failed`.** The `WebhookEventName::PAYMENT_FAILED` constant is now `WebhookEventName::ORDER_PAYMENT_FAILED` (value `order.payment_failed`), and the `PaymentFailed` event DTO is now `Vatly\API\Webhooks\Events\OrderPaymentFailed`. The OpenAPI `webhooks:` block and the `eventName` enums were updated to match. **Breaking** — there is no backwards-compatible alias; update references to the new name.

## v0.1.0-alpha.16

### Added

- **Webhook event DTOs** now live in this package under `Vatly\API\Webhooks\Events\*` (immutable DTOs: `OrderPaid`, `OrderCanceled`, `OrderChargebackReceived`, `OrderChargebackReversed`, `OrderPaymentFailed`, `RefundCompleted`, `RefundFailed`, `RefundCanceled`, `SubscriptionStarted`, `SubscriptionBillingUpdated`, `SubscriptionResumed`, `SubscriptionCanceledImmediately`, `SubscriptionCanceledWithGracePeriod`, `SubscriptionCancellationGracePeriodCompleted`, `CheckoutPaid`, `CheckoutFailed`, `CheckoutCanceled`, `CheckoutExpired`, `WebhookReceived`, `UnsupportedWebhookReceived`). These were previously owned by `vatly-fluent-php`; api-php is now the source of truth. Part of the [webhook-DTO consolidation](https://github.com/) harmonization effort.
- `Vatly\API\Webhooks\Concerns\ParsesWebhookMandate` and `Vatly\API\Webhooks\Concerns\NormalizesWebhookMetadata` traits used by the event DTOs.
- `Vatly\API\Data\OrderLineData` — immutable per-line DTO (`vatlyId`, `description`, `quantity`, `basePrice`/`total`/`subtotal` in cents, `taxSummary` as `TaxSummaryCollection`, `productType`, `productId`) with `fromApiOrderLine()`.
- `Vatly\API\Types\Money::toCents(): int` — converts a decimal-string money value to integer cents using exact integer math (no float rounding).

### Notes

- Event money fields are integer cents and the tax breakdown is `Vatly\API\Types\TaxSummaryCollection` (replacing fluent's `Types\TaxSummary`). The incoming-webhook payload shapes are described in the `webhooks:` section of `openapi.yaml`.

