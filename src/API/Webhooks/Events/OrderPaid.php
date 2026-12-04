<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\Order as ApiOrder;
use Vatly\API\Types\Discount;
use Vatly\API\Types\Money;
use Vatly\API\Types\OrderLineData;
use Vatly\API\Types\TaxSummaryCollection;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\Concerns\NormalizesWebhookMetadata;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing an order being paid at Vatly.
 *
 * Carries the full tax breakdown so consumers can materialize a local invoice
 * without a follow-up API call. The signed webhook payload is the authoritative
 * snapshot — its `object` is byte-identical to the `GET /orders/{id}` body — so
 * {@see \Vatly\API\Webhooks\WebhookEventFactory} hydrates this event straight
 * from that payload, with no follow-up API GET.
 *
 * @immutable
 */
class OrderPaid implements WebhookEventInterface
{
    use ExposesWebhookPayload;
    use NormalizesWebhookMetadata;

    public const VATLY_EVENT_NAME = WebhookEventName::ORDER_PAID;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $orderId,
        public readonly string $status,
        public readonly Money $total,
        public readonly Money $subtotal,
        public readonly TaxSummaryCollection $taxSummary,
        public readonly ?string $invoiceNumber,
        public readonly ?string $paymentMethod,
        public readonly bool $testmode,
        /** @var array<string, mixed>|null */
        public readonly ?array $metadata = null,
        /**
         * The order's lines, mapped from the enriched API order. Empty for
         * back-compat when an order carries none.
         *
         * @var OrderLineData[]
         */
        public readonly array $lines = [],
        /**
         * Customer-portal URL of the order's invoice (`links.customerInvoice`),
         * so consumers need no follow-up GetOrder to link to it. Null when the
         * payload carries no invoice link. The URL is signed and expires after
         * 72 hours (the customer then sees a page to request a new link), so
         * store it if useful but do not treat it as permanent.
         */
        public readonly ?string $customerInvoiceUrl = null,
        /**
         * Every discount on the order, each listed once with the amount it
         * takes off all lines added up. Empty when the order has no discount
         * or the payload leaves the key out. Match an entry to its share on
         * each line by `id`.
         *
         * @var Discount[]
         */
        public readonly array $discounts = [],
    ) {
        //
    }

    public static function fromApiOrder(ApiOrder $order): self
    {
        return new self(
            customerId: $order->customerId ?? '',
            orderId: $order->id,
            status: $order->status,
            total: $order->total,
            subtotal: $order->subtotal,
            taxSummary: $order->taxSummary,
            invoiceNumber: $order->invoiceNumber,
            paymentMethod: $order->paymentMethod,
            testmode: $order->testmode,
            metadata: self::normalizeMetadata($order->metadata),
            lines: self::mapLines($order),
            customerInvoiceUrl: $order->links->customerInvoice->href ?? null,
            discounts: $order->discounts,
        );
    }

    /**
     * Map the API order's lines (the `OrderLineCollection` hydrated from the
     * signed webhook payload) into immutable {@see OrderLineData} DTOs.
     *
     * `productType`/`productId` are read straight off the API line and carried
     * as raw strings.
     *
     * @return OrderLineData[]
     */
    private static function mapLines(ApiOrder $order): array
    {
        $lines = [];

        foreach ($order->lines() as $line) {
            $lines[] = OrderLineData::fromApiOrderLine($line);
        }

        return $lines;
    }
}
