# Checkouts

Checkouts create hosted payment pages for your customers. When a checkout completes successfully, an Order is created.

> **Authoritative field reference.** This page covers the common cases. The complete, canonical request/response schema — every accepted field, its type, and its validation rules — lives in the [OpenAPI spec](https://docs.vatly.com/openapi.yaml) (see the `Checkout`, `CheckoutProduct`, and `Money` schemas). When in doubt about what a field is named or whether it exists, trust the spec, not an example.

## The Checkout Resource

Below you'll find all properties for the Vatly Checkout resource.

### Properties

| Name | Type | Description |
| --- | --- | --- |
| `id` | `string` | Unique identifier for the checkout (`checkout_...`). |
| `resource` | `string` | Always `checkout`. |
| `status` | `string` | The status of the checkout: `created`, `paid`, `canceled`, `failed`, or `expired`. |
| `customerId` | `string \| null` | The customer ID, or `null` when the checkout has no associated customer yet. |
| `orderId` | `string \| null` | Order ID (available after successful payment). |
| `testmode` | `bool` | Whether this is a test checkout. |
| `redirectUrlSuccess` | `string` | Success redirect URL. |
| `redirectUrlCanceled` | `string` | Cancel redirect URL. |
| `metadata` | `array \| null` | Your custom metadata, string values keyed by string. `null` when none was set. |
| `locale` | `string \| null` | The language the hosted checkout is presented in (`en`, `de`, `fr`, `nl`, `es`, `it`, `pt`, `pl`, `cs`, `ca`, `da`, `el`, `fi`, `hu`, `is`, `lt`, `lv`, `nb`, `sk`, `sl`, `sv`, `tr`), echoed back as the folded language. `null` means none was specified and the checkout picks a language from the shopper's browser. |
| `expiresAt` | `string \| null` | Expiration timestamp (ISO 8601). |
| `createdAt` | `string` | Creation timestamp (ISO 8601). |
| `links` | `CheckoutLinks` | Links to this checkout, the hosted checkout page (`checkoutUrl`) and the order (`null` until there is one). |

---

## Create a checkout

`POST /v1/checkouts`



Create a new hosted checkout for your customer.

### Required attributes

| Name | Type | Description |
| --- | --- | --- |
| `products` | `array` | An array of product items. See [Product items](#product-items) below for the accepted per-item fields. |
| `redirectUrlSuccess` | `string` | The URL to redirect after successful payment. |
| `redirectUrlCanceled` | `string` | The URL to redirect if the customer cancels. |

### Optional attributes

| Name | Type | Description |
| --- | --- | --- |
| `customerId` | `string` | Existing customer ID to associate with this checkout. |
| `billingAddress` | `array` | Editable prefill for the billing address fields on the hosted checkout (`fullName`, `companyName`, `taxId`, `streetAndNumber`, `streetAdditional`, `city`, `region`, `postalCode`, `country`). Send only these fields; Vatly will start rejecting other fields with `422`. A supplied `country` takes precedence over the shopper's IP address for determining their country. A supplied `taxId` is only a prefill, and is not registered until the buyer submits the checkout. |
| `metadata` | `array \| null` | Your custom metadata: string values only, at most 50 keys, keys up to 40 characters and values up to 500 characters (anything else returns `422`). `null` is the same as leaving it out. |
| `locale` | `string` | Language to present the hosted checkout in — set this when you already know the customer's language. Accepts a bare language code (`de`), a BCP 47 tag (`de-AT`), or a POSIX/ISO 15897 locale (`de_DE`); all three fold to the language. Supported: `en`, `de`, `fr`, `nl`, `es`, `it`, `pt`, `pl`, `cs`, `ca`, `da`, `el`, `fi`, `hu`, `is`, `lt`, `lv`, `nb`, `sk`, `sl`, `sv`, `tr` (anything else returns `422`). Norwegian is served as `nb`; `no` and `nn` fold to it. Omit (or `null`) to detect the language from the shopper's `Accept-Language` header, falling back to English. The response echoes back the folded language. |
| `discounts` | `array \| null` | A discount on the whole checkout: at most one entry for now (a second returns `422`). Each entry has a `percentage` or a fixed `amount` (a `Money` array in `EUR`), not both, plus an optional `description`. See [Discounts](#discounts). |




```php
$checkout = $vatly->checkouts->create([
    'products' => [
        [
            'id' => 'subscription_plan_abc123',
            'quantity' => 1,
            'trialDays' => 14,
        ]
    ],
    'redirectUrlSuccess' => 'https://yourapp.com/success',
    'redirectUrlCanceled' => 'https://yourapp.com/canceled',
    'customerId' => 'customer_xyz789',
    'locale' => 'de', // optional; present the hosted checkout in German
    'metadata' => [
        'user_id' => '12345',
    ],
]);

echo $checkout->locale; // 'de'

// Redirect to hosted checkout
$checkoutUrl = $checkout->links->checkoutUrl->href;
```

If you want to provide your own idempotency key for this request, pass it in the optional second argument:

```php
$checkout = $vatly->checkouts->create([
    'products' => [
        [
            'id' => 'subscription_plan_abc123',
            'quantity' => 1,
        ],
    ],
    'redirectUrlSuccess' => 'https://yourapp.com/success',
    'redirectUrlCanceled' => 'https://yourapp.com/canceled',
], [
    'idempotencyKey' => 'checkout-create-123',
]);
```

If you omit `idempotencyKey`, the SDK generates an `Idempotency-Key` header automatically.

### Product items

Each entry in `products` references a product you have already created, in the [Vatly dashboard](https://my.vatly.com) or with [`oneOffProducts->create()`](OneOffProducts.md) or [`subscriptionPlans->create()`](SubscriptionPlans.md). The `id` is either a `one_off_product_…` or `subscription_plan_…` id.

To charge an amount other than the product's own price, set a `price` override (a `Money` array in `EUR`). To discount one product, set its own `discounts`; see [Discounts](#discounts). To start a subscription plan with a trial, set `trialDays` to at least `1`; omit it or pass `null` for no trial. A `trialDays` below `1` throws an `ApiException` before the request is sent, and a `trialDays` on a one-off product returns `422`. For the full list of accepted item fields and their validation rules, see the `CheckoutProduct` schema in the [OpenAPI spec](https://docs.vatly.com/openapi.yaml).

```php
// Override the price of a pre-configured product at checkout time.
$checkout = $vatly->checkouts->create([
    'products' => [
        [
            'id' => 'one_off_product_Vr8kQdFhSrG4Y3DnfsdqH',
            'quantity' => 2,
            'price' => [
                'value' => '49.99',
                'currency' => 'EUR',
            ],
        ],
    ],
    'redirectUrlSuccess' => 'https://yourapp.com/success',
    'redirectUrlCanceled' => 'https://yourapp.com/canceled',
]);
```

```json
{
  "id": "checkout_abc123",
  "status": "created",
  "merchantId": "merchant_xyz",
  "orderId": null,
  "testmode": false,
  "redirectUrlSuccess": "https://yourapp.com/success",
  "redirectUrlCanceled": "https://yourapp.com/canceled",
  "metadata": {"user_id": "12345"},
  "createdAt": "2024-12-14T13:32:24.000Z",
  "_links": {
    "checkoutUrl": "https://pay.vatly.com/checkout_abc123"
  }
}
```



---

### Discounts

Send `discounts` with one entry: a `percentage` (above 0 and below 100, at most three decimals) or a fixed `amount` in `EUR`, not both. An optional `description` (up to 255 characters) labels it on the checkout and the invoice. It reduces the first payment of each product only; renewals are charged the full price.

A fixed `amount` follows the products' tax basis: it excludes taxes on tax-exclusive products and includes them on tax-inclusive ones. On a subscription on trial it comes off the first payment after the trial, on tax-inclusive prices too. Validation errors are keyed by position, such as `discounts.0.percentage`.

```php
$checkout = $vatly->checkouts->create([
    'products' => [
        ['id' => 'subscription_plan_Rk5pQrSvWm8NjLhYbUcP'],
    ],
    'discounts' => [
        ['description' => 'Black Friday', 'percentage' => 20],
        // or: ['description' => 'Welcome', 'amount' => ['value' => '10.00', 'currency' => 'EUR']],
    ],
    'redirectUrlSuccess' => 'https://example.com/success',
    'redirectUrlCanceled' => 'https://example.com/canceled',
]);
```

#### A discount on one product

Each product item takes its own `discounts`, with the same shape and at most one entry. A percentage is taken of the product's line (price × quantity), and a fixed `amount` comes off the whole line, not off each unit; it must be below the line's amount, on the product's own price basis. Like a checkout discount, it reduces the product's first payment only, and a product priced at 0 cannot take one.

Product discounts apply first, and the checkout's own `discounts` then apply to what they leave: €10.00 off a €100.00 tax-exclusive product and then 10% off the checkout leaves €81.00 before tax.

```php
$checkout = $vatly->checkouts->create([
    'products' => [
        [
            'id' => 'one_off_product_Vr8kQdFhSrG4Y3DnfsdqH',
            'discounts' => [
                ['description' => 'Launch offer', 'amount' => ['value' => '10.00', 'currency' => 'EUR']],
            ],
        ],
    ],
    'discounts' => [
        ['description' => 'Black Friday', 'percentage' => 10],
    ],
    'redirectUrlSuccess' => 'https://example.com/success',
    'redirectUrlCanceled' => 'https://example.com/canceled',
]);
```

The resulting order and its lines list every discount under `discounts`; see [Discounts on the order](Orders.md#discount-properties).

## Retrieve a checkout

`GET /v1/checkouts/:id`



Retrieve a checkout by its ID.




```php
$checkout = $vatly->checkouts->get('checkout_abc123');

echo $checkout->id;
echo $checkout->status;
echo $checkout->links->checkoutUrl->href;

if ($checkout->isPaid()) {
    $orderId = $checkout->orderId;
}
```



---

## List all checkouts

`GET /v1/checkouts`



Retrieve a paginated list of all your checkouts.

### Optional attributes

| Name | Type | Description |
| --- | --- | --- |
| `startingAfter` | `string` | A cursor for pagination: return the page after this checkout ID. |
| `endingBefore` | `string` | A cursor for pagination: return the page before this checkout ID. |
| `limit` | `integer` | The number of checkouts to return (default: 10, max: 100). |




```php
// Get all checkouts (paginated)
$checkouts = $vatly->checkouts->page();

foreach ($checkouts as $checkout) {
    echo $checkout->id . ': ' . $checkout->status;
}

// Pass the cursors and limit in order: startingAfter, endingBefore, limit
$checkouts = $vatly->checkouts->page('checkout_last_id', null, 25);
```



---

## Checkout statuses

| Status | Description |
|--------|-------------|
| `created` | Checkout is active, awaiting payment. It stays `created` while the buyer retries after a canceled, failed or expired payment attempt. |
| `paid` | Payment successful, order created |
| `canceled` | Customer canceled the checkout with its own cancel button. Before the rollout on 7 December 2026 a cancel on the payment provider's page also set this status. |
| `failed` | Historical only: the checkout's payment failed before the rollout on 7 December 2026. Since then a failed payment leaves the checkout `created` so the buyer can try again. |
| `expired` | Checkout expired without completion |

---

## Helper methods



The Checkout object provides convenient helper methods.




```php
$checkout->isCreated();  // true if status is 'created'
$checkout->isPaid();     // true if status is 'paid'
$checkout->isCanceled(); // true if status is 'canceled'
$checkout->isFailed();   // true if status is 'failed' (checkouts from before the rollout on 7 December 2026)
$checkout->isExpired();  // true if status is 'expired'
```
