<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\Refund as ApiRefund;
use Vatly\API\Resources\RefundLineCollection;
use Vatly\API\Types\Money;
use Vatly\API\Types\TaxSummaryCollection;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\Concerns\NormalizesWebhookMetadata;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a pending refund being canceled before it is sent at Vatly.
 *
 * Carries the full tax breakdown so consumers can reconcile a local refund row
 * without a follow-up API call. The webhook event factory hydrates this event
 * straight from the fat, signed refund webhook payload (byte-identical to
 * `GET /v1/refunds/{id}`), so the breakdown is authoritative with zero network
 * round-trip, mirroring the `order.paid` pattern.
 *
 * @immutable
 */
class RefundCanceled implements WebhookEventInterface
{
    use ExposesWebhookPayload;
    use NormalizesWebhookMetadata;

    public const VATLY_EVENT_NAME = WebhookEventName::REFUND_CANCELED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $refundId,
        public readonly string $status,
        public readonly Money $total,
        public readonly Money $subtotal,
        public readonly TaxSummaryCollection $taxSummary,
        public readonly string $originalOrderId,
        public readonly bool $testmode,
        /**
         * The credit order Vatly created from this refund, when one exists; its
         * customerInvoice is the credit note. Typically null for a canceled
         * refund (no credit order materialized), but carried for consistency with
         * the other refund events and so consumers never need a follow-up GetRefund.
         */
        public readonly ?string $orderId = null,
        /**
         * The `metadata` sent when the refund was created, as a string map, or
         * null when none was sent (including refunds created before Vatly stored
         * refund metadata).
         *
         * @var array<string, mixed>|null
         */
        public readonly ?array $metadata = null,
        /**
         * The refund's lines. Each carries `originalOrderLineId`, `productType`
         * and `productId`, so you can tell which product a partial refund was
         * for. Null when the payload has no `lines` key.
         */
        public readonly ?RefundLineCollection $lines = null,
    ) {
        //
    }

    public static function fromApiRefund(ApiRefund $refund): self
    {
        return new self(
            customerId: $refund->customerId,
            refundId: $refund->id,
            status: $refund->status,
            total: $refund->total,
            subtotal: $refund->subtotal,
            taxSummary: $refund->taxSummary,
            originalOrderId: $refund->originalOrderId,
            testmode: $refund->testmode,
            orderId: $refund->orderId,
            metadata: self::normalizeMetadata($refund->metadata),
            lines: isset($refund->lines) ? $refund->lines() : null,
        );
    }
}
