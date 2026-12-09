# Orders

Orders are created automatically when a checkout completes successfully or when a subscription renews.

## The Order Resource

Below you'll find all properties for the Vatly Order resource.

### Properties

| Name | Type | Description |
| --- | --- | --- |
| `id` | `string` | Unique identifier for the order (`order_...`). |
| `resource` | `string` | Always `order`. |
| `customerId` | `string \| null` | The customer ID, or `null` for orders with no associated customer. |
| `status` | `string` | The order status (see [Order statuses](#order-statuses)). |
| `cancellationReason` | `string \| null` | Why the order was canceled: `payment_failure` when payment recovery for this unpaid order was exhausted, or `subscription_canceled` when every subscription an unstarted renewal order would bill has ended (`CancellationReason::PAYMENT_FAILURE`, `CancellationReason::SUBSCRIPTION_CANCELED`). More values may be added. `null` unless the status is `canceled`, and `null` for orders canceled before this field existed. |
| `total` | `Money` | Total amount including taxes. |
| `subtotal` | `Money` | Subtotal amount before taxes. |
| `reversedSubtotal` | `Money` | Amount of the captured payment returned to the customer, before taxes, via refund or chargeback (settled). |
| `refundableSubtotal` | `Money` | Remaining amount that can still be refunded, before taxes. |
| `taxSummary` | `TaxSummaryCollection` | Tax breakdown by rate. |
| `lines` | `array` | The order lines. Use `$order->lines()` for a collection of `OrderLine` objects. |
| `discounts` | `Discount[]` | Every discount on the order, each listed once with the amount it takes off all lines added up. Empty when the order has no discount. Match an entry to its share on each line by `id`. See [Discount properties](#discount-properties). |
| `customerDetails` | `Address` | Customer billing details. |
| `paymentMethod` | `string \| null` | The payment method used, for example `ideal` or `creditcard`. |
| `invoiceNumber` | `string \| null` | The invoice number, assigned after payment. |
| `testmode` | `bool` | Whether this is a test order. |
| `metadata` | `array \| null` | Your custom metadata, string values keyed by string. `null` when none was set. |
| `createdAt` | `string` | Creation timestamp (ISO 8601). |
| `links` | `OrderLinks` | Links to this order, the customer (`null` for orders with no associated customer) and the customer invoice. The `customerInvoice` URL is signed and expires after 72 hours (the customer then sees a page to request a new link). |

### Order line properties

| Name | Type | Description |
| --- | --- | --- |
| `id` | `string` | Unique identifier for the order line. |
| `description` | `string` | Line description. |
| `quantity` | `int` | Quantity. On a subscription line this is the quantity of one subscription, not a count of subscriptions. |
| `basePrice` | `Money` | Price per unit before discounts, on the product's tax basis: excluding taxes for tax-exclusive products, including them for tax-inclusive products. |
| `total` | `Money` | Line total including taxes, after discounts. |
| `subtotal` | `Money` | Line subtotal before taxes, after discounts. |
| `taxes` | `TaxSummaryCollection` | Tax breakdown for this line. |
| `productType` | `string \| null` | The linked resource type: `subscription_plan` on an initial subscription signup line, `subscription` on a renewal or immediate-update line, `one_off_product` for a one-off product. `null` when the line has no product link. |
| `productId` | `string \| null` | The linked resource's ID: a plan ID for `subscription_plan`, a subscription ID for `subscription`. |
| `relatedResources` | `OrderLineRelatedResources \| null` | Additional relationships for this line. `null` on historical lines and on lines unrelated to a subscription. |
| `relatedResources->subscriptionId` | `string \| null` | The subscription this line belongs to, on signup, renewal and immediate-update lines alike. `null` on a signup line while the subscription is not available yet; retrieve the order again later to read it. |
| `discounts` | `Discount[]` | This line's share of each discount, in the order they apply. Empty when the line has no discount. `subtotal`, `taxes` and `total` are already net of it. |

To find the subscription a paid checkout created, follow the checkout's `orderId` and read the lines' `relatedResources`:

```php
$order = $vatly->orders->get($checkout->orderId);

foreach ($order->lines() as $line) {
    $subscriptionId = $line->relatedResources?->subscriptionId;
}
```

A subscription ID alone does not mean the subscription is active. Check the subscription's status before granting access.

---

### Discount properties

| Name | Type | Description |
| --- | --- | --- |
| `id` | `string \| null` | Identifies this discount on this order; a line's share and the order's entry carry the same id. Every order and renewal gets new ids. `null` only on discounts applied before ids existed. |
| `description` | `string \| null` | The label sent with the discount, if any. |
| `discountType` | `string \| null` | `percentage` or `fixed_amount` (`DiscountType::PERCENTAGE`, `DiscountType::FIXED_AMOUNT`). More values may be added; treat an unknown one as a discount of an unknown kind. |
| `percentage` | `string \| null` | The percentage taken off, as a decimal string, such as `"20.00"`. `null` for a fixed amount. |
| `amount` | `Money` | The amount taken off, always excluding taxes: €10.00 off a €121.00 price at a 21% tax rate reads `8.26`. |

The `order.paid` and `order.payment_failed` webhook events carry the same `discounts` on the event and on each `OrderLineData`.

## Retrieve an order

`GET /v1/orders/:id`



Retrieve an order by its ID.




```php
$order = $vatly->orders->get('order_abc123');

echo $order->status;
echo $order->total->value . ' ' . $order->total->currency;

if ($order->isPaid()) {
    echo 'Invoice: ' . $order->invoiceNumber;
}

if ($order->isCanceled()) {
    echo 'Canceled because: ' . ($order->cancellationReason ?? 'unknown');
}
```



---

## List all orders

`GET /v1/orders`



Retrieve a paginated list of all orders.

### Optional attributes

| Name | Type | Description |
| --- | --- | --- |
| `startingAfter` | `string` | A cursor for pagination: return the page after this order ID. |
| `endingBefore` | `string` | A cursor for pagination: return the page before this order ID. |
| `limit` | `integer` | The number of orders to return (default: 10, max: 100). |




```php
$orders = $vatly->orders->page();

foreach ($orders as $order) {
    echo $order->id . ': ' . $order->total->value . ' ' . $order->total->currency;
}

// Pass the cursors and limit in order: startingAfter, endingBefore, limit
$orders = $vatly->orders->page('order_abc123', null, 25);
```



---

## Order statuses

| Status | Description |
|--------|-------------|
| `created` | Order has just been created |
| `pending` | Payment is being processed |
| `paid` | Payment successful |
| `canceled` | Order has been canceled |
| `expired` | Order has expired |

A failed payment does not change the order to a status of its own. You receive the `order.payment_failed` webhook while Vatly tries to recover the payment. If recovery is exhausted, the order is `canceled` with `cancellationReason: payment_failure`, and you receive `order.canceled`.

---

## Helper methods



The Order object provides convenient helper methods.




```php
$order->isCreated();   // true if status is 'created'
$order->isPending();   // true if status is 'pending'
$order->isPaid();      // true if status is 'paid'
$order->isCanceled();  // true if status is 'canceled'
$order->isExpired();   // true if status is 'expired'

$order->isReversed();          // true if any of the payment was returned to the customer
$order->isPartiallyReversed(); // true if some, but not all, of the payment was returned
$order->isFullyReversed();     // true if the full payment was returned
```
