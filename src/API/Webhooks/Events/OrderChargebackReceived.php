<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\Chargeback as ApiChargeback;
use Vatly\API\Types\Money;
use Vatly\API\Types\TaxSummaryCollection;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a chargeback being received against an order at Vatly.
 *
 * Dispatched so drivers can react — e.g. suspend access tied to the order and
 * open the dispute window. The envelope's `entityId` is the order ID, so the
 * driver can locate the affected order directly.
 *
 * The signed webhook payload is the authoritative snapshot — its `object` is
 * byte-identical to the `GET /chargebacks/{id}` body — so
 * {@see \Vatly\API\Webhooks\WebhookEventFactory} hydrates this event straight
 * from that payload (no follow-up API GET). It therefore carries the customer
 * id, dispute status, and the full tax breakdown — enough to persist a local
 * row and reconcile the reversed VAT. {@see self::fromWebhook()} remains as a
 * sparse fallback for builders that only have the envelope (`orderId`,
 * `chargebackId`, `originalOrderId`, `reason`).
 *
 * @immutable
 */
class OrderChargebackReceived implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::ORDER_CHARGEBACK_RECEIVED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $chargebackId,
        public readonly string $originalOrderId,
        public readonly bool $testmode,
        public readonly ?string $reason = null,
        public readonly string $customerId = '',
        public readonly string $status = '',
        public readonly ?Money $total = null,
        public readonly ?Money $subtotal = null,
        public readonly ?TaxSummaryCollection $taxSummary = null,
        public readonly string $currency = '',
    ) {
        //
    }

    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            orderId: $webhook->entityId,
            chargebackId: $webhook->object['id'] ?? '',
            originalOrderId: $webhook->object['originalOrderId'] ?? $webhook->entityId,
            testmode: $webhook->testmode,
            reason: $webhook->object['reason'] ?? null,
        ), $webhook);
    }

    public static function fromApiChargeback(ApiChargeback $chargeback): self
    {
        return new self(
            orderId: $chargeback->originalOrderId,
            chargebackId: $chargeback->id,
            originalOrderId: $chargeback->originalOrderId,
            testmode: $chargeback->testmode,
            reason: $chargeback->reason !== '' ? $chargeback->reason : null,
            customerId: $chargeback->customerId,
            status: $chargeback->status,
            total: $chargeback->total,
            subtotal: $chargeback->subtotal,
            taxSummary: $chargeback->taxSummary,
            currency: $chargeback->total->currency,
        );
    }
}
