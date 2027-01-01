# Subscriptions

Subscriptions are created automatically when a customer completes a checkout for a subscription plan. You can then manage the subscription lifecycle through the API.

## The Subscription Resource

Below you'll find all properties for the Vatly Subscription resource.

### Properties

| Name | Type                | Description |
| --- |---------------------| --- |
| `id` | `string`            | Unique identifier for the subscription (`subscription_...`). |
| `resource` | `string`            | Resource type, always `subscription`. |
| `customerId` | `string`            | ID of the customer who owns this subscription. |
| `subscriptionPlanId` | `string`            | ID of the subscription plan this subscription is based on. |
| `testmode` | `bool`              | Whether this subscription is in test mode. |
| `name` | `string`            | Name of the subscription (from the plan). |
| `description` | `string`            | Description of the subscription. |
| `billingAddress` | `Address`           | Customer's billing address for this subscription. |
| `basePrice` | `Money`             | Price per billing cycle before taxes. |
| `quantity` | `int`               | Number of subscription units (e.g. seats). |
| `interval` | `string`            | Billing interval unit: `month` or `year` (subscriptions on plans created before that restriction can show `day` or `week`). |
| `intervalCount` | `int`               | Number of interval units between billing cycles. |
| `status` | `string`            | The subscription status (see [Subscription statuses](#subscription-statuses)). |
| `cancellationReason` | `string \| null`    | Why the subscription was canceled — `payment_failure` (recovery exhausted after failed renewals), `merchant_request`, or `customer_request` (self-service portal) — or `null` unless a cancellation has been requested. See `Vatly\API\Types\CancellationReason`. |
| `startedAt` | `string \| null`    | When the subscription started (ISO 8601), or `null` while it has not started yet. |
| `endedAt` | `string \| null`    | When the subscription ended (ISO 8601). |
| `canceledAt` | `string \| null`    | When the subscription was canceled (ISO 8601). |
| `renewedAt` | `string \| null`    | When the subscription was last renewed (ISO 8601). |
| `renewedUntil` | `string \| null`    | End of the last paid billing period (ISO 8601). Set from the start for a subscription without a trial, since the checkout pays the first period. Null during a trial, and after an immediate change of interval or billing date that moves the period, until the next paid renewal. |
| `nextRenewalAt` | `string \| null`    | When the next renewal will be attempted (ISO 8601). Null if canceled or ended. |
| `trialUntil` | `string \| null`    | When the trial period ends (ISO 8601). Null if not in trial or trial has ended. |
| `mandate` | `Mandate \| null`   | Payment method on file (`method`, `maskedIdentifier`). Null when the subscription has no mandate yet. |
| `scheduledUpdate` | `ScheduledSubscriptionUpdate \| null` | The target values for a change scheduled to take effect at the next billing cycle — set by an update with `applyImmediately: false` — or `null` when nothing is pending. A typed [`ScheduledSubscriptionUpdate`](../src/API/Types/ScheduledSubscriptionUpdate.php) carrying `subscriptionPlanId`, `name`, `description`, `basePrice` (`Money`), `quantity`, `interval`, `intervalCount`, and `effectiveAt` (next-renewal date the change applies, nullable). Always present on both the REST resource and webhook deliveries, so this is the authoritative way to reconcile a pending change. |
| `links` | `SubscriptionLinks` | HATEOAS links to related resources (`self`, `customer`). |

---

## Retrieve a subscription

`GET /v1/subscriptions/:id`



Retrieve a subscription by its ID.




```php
$subscription = $vatly->subscriptions->get('subscription_abc123');

echo $subscription->status;
echo $subscription->subscriptionPlanId;

if ($subscription->isActive()) {
    echo 'Subscription is active';
}
```



---

## List all subscriptions

`GET /v1/subscriptions`



Retrieve a paginated list of all subscriptions.

### Optional attributes

| Name | Type | Description |
| --- | --- | --- |
| `startingAfter` | `string` | A cursor for pagination: return the page after this subscription ID. |
| `endingBefore` | `string` | A cursor for pagination: return the page before this subscription ID. |
| `limit` | `integer` | The number of subscriptions to return (default: 10, max: 100). |




```php
$subscriptions = $vatly->subscriptions->page();

foreach ($subscriptions as $subscription) {
    echo $subscription->id . ': ' . $subscription->status;
}

// Pass the cursors and limit in order: startingAfter, endingBefore, limit
$subscriptions = $vatly->subscriptions->page('subscription_last_id', null, 25);

// One customer's subscriptions (GET /v1/customers/:customerId/subscriptions)
$subscriptions = $vatly->customerSubscriptions->pageForCustomerId('customer_abc123');
```



---

## Update a subscription

`PATCH /v1/subscriptions/:id`



Change a subscription's plan, quantity and/or price. **At least one of
`subscriptionPlanId`, `quantity`, or `price` is required.**

### Optional attributes

| Name | Type | Description |
| --- | --- | --- |
| `subscriptionPlanId` | `string` | Switch to a new plan (`subscription_plan_...`). Must match the subscription's testmode. |
| `quantity` | `int` | The **new total** quantity (e.g. number of seats). This sets the quantity to the given value — it is not added to the current quantity. |
| `price` | `array` | Override the recurring price: `['value' => '99.99', 'currency' => 'EUR']`. The `currency` must match the subscription's currency. Provide `price` alone to change the price in place, or combine it with `subscriptionPlanId` to switch plans at a custom price (overriding the new plan's default). |
| `prorate` | `bool` | How an immediate change is priced (default `true`). `true` charges the new price for the time left on the cycle, minus a credit for the old price over that same time. `false` charges the full new price for the current cycle on top of what was already paid. **`false` does not skip the charge:** use `prorationCharge` for that. Ignored when `prorationCharge` is `false`. |
| `prorationCharge` | `bool` | Whether an immediate change is charged at all (default `true`). With `false`, the change applies now and nothing is charged for it: a downgrade gets no credit. The next renewal bills the new price, unless a change is already scheduled for that renewal: that change still applies. During a trial, the trial keeps running and its end bills the new plan. Sending `invoiceImmediately: true`, `anchor`, `resetAnchor`, `trialUntil` or a plan with a different interval with `false` returns `422`. |
| `applyImmediately` | `bool` | Apply the change now (`true`) or at the end of the current period (`false`, default). |
| `invoiceImmediately` | `bool` | Invoice and charge the proration now instead of on the next renewal. Only applies when `applyImmediately` and `prorate` are both `true`. The proration order is created and charged asynchronously, typically within 15 to 30 minutes, so `update()` does not return it. Vatly waits briefly so that other charges for the same customer made around the same time are combined into one order and one payment instead of several. Follow the `order.paid` webhook (or `order.payment_failed`), whose order line has `relatedResources->subscriptionId` set to the subscription. In test mode, settle or decline its pending payment with `$vatly->testHelpers->simulateOrderPayment()`. Defaults to `false`, which parks the proration delta on the current cycle and bills it as a line on the next renewal invoice (and waives it if the subscription is cancelled first). **Set this to `true` on yearly and other long-interval plans**, where the deferral to the next renewal costs you the most. |
| `anchor` | `string \| null` | Set the billing anchor to a specific date (`YYYY-MM-DD`, UTC). `null` is the same as leaving it out. Cannot be combined with `resetAnchor`. |
| `resetAnchor` | `bool` | Reset the billing anchor to now. Cannot be combined with `anchor`. |
| `trialUntil` | `string \| null` | Extend or set a trial until this date (ISO 8601). Cannot be combined with `anchor`. |

```php
// Change the quantity (new total) and pass a custom idempotency key.
$subscription = $vatly->subscriptions->update('subscription_123', [
    'quantity' => 2,
], [
    'idempotencyKey' => 'subscription-update-123',
]);

// Switch plan at a custom price (currency must match the subscription).
$subscription = $vatly->subscriptions->update('subscription_123', [
    'subscriptionPlanId' => 'subscription_plan_Wt5mNvBxKw7YcZaEjLhR',
    'price' => ['value' => '99.99', 'currency' => 'EUR'],
    'applyImmediately' => true,
]);

// Switch plan now without charging for the change. The next renewal bills the new price.
$subscription = $vatly->subscriptions->update('subscription_123', [
    'subscriptionPlanId' => 'subscription_plan_Wt5mNvBxKw7YcZaEjLhR',
    'applyImmediately' => true,
    'prorationCharge' => false,
]);
```

If you already have a `Subscription` resource instance, set the key on the client before calling the resource method:

```php
$vatly->setIdempotencyKey('subscription-update-123');

$subscription->update([
    'quantity' => 2,
]);
```

If you do not provide a custom key, the SDK generates one automatically for the `PATCH` request.



---

## Cancel a subscription

`DELETE /v1/subscriptions/:id`



Cancel a subscription. By default it stays active until the end of the current billing period, and you can resume it until then. Pass `immediately: true` to end it now.

`cancel()` returns nothing: the API answers `204 No Content`. Fetch the subscription again to read its new status, or handle the `subscription.canceled_with_grace_period` or `subscription.canceled_immediately` webhook.

```php
$vatly->subscriptions->cancel('subscription_abc123');

// Read the new state
$subscription = $vatly->subscriptions->get('subscription_abc123');
echo $subscription->status;        // 'on_grace_period'
echo $subscription->renewedUntil;  // End of the last paid billing period

// Or end another subscription now instead of at the end of the period
$vatly->subscriptions->cancel('subscription_other', immediately: true);
```

If you already have a `Subscription` resource instance:

```php
$subscription->cancel();                  // at the end of the period
// or
$subscription->cancel(immediately: true); // now
```

The instance is not updated; fetch the subscription again with `get()` to read its new status.



---

## Resume a subscription

`POST /v1/subscriptions/:id/resume`



Reverse a pending cancellation while the subscription is still on its grace period. Once a subscription has fully ended it cannot be resumed.




```php
$subscription = $vatly->subscriptions->resume('subscription_abc123');

echo $subscription->status; // 'active'
```

If you already have a `Subscription` resource instance:

```php
$subscription->resume();
```



---

## Subscription statuses

| Status | Description |
|--------|-------------|
| `active` | Subscription is active and will renew |
| `created` | Subscription has been created but not yet started |
| `trial` | Subscription is in trial period |
| `on_grace_period` | Subscription is canceled but still active until the period ends |
| `paused` | Subscription is temporarily paused |
| `canceled` | Subscription has been canceled |

---

## Helper methods



The Subscription object provides convenient helper methods.




```php
$subscription->isActive();         // true if status is 'active'
$subscription->isTrial();          // true if status is 'trial'
$subscription->isOnGracePeriod();  // true if status is 'on_grace_period'
$subscription->isCanceled();       // true if status is 'canceled'
```
