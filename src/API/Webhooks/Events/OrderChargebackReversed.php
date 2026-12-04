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
 * Event representing a previously-received chargeback being reversed at Vatly.
 *
 * Counterpart to {@see OrderChargebackReceived}: dispatched so drivers can
 * reinstate access they suspended on the original chargeback. The envelope's
 * `entityId` is the order ID.
 *
 * Enriched via `GetChargeback` when that action is wired (same rationale as
 * {@see OrderChargebackReceived}); otherwise built from the sparse webhook
 * payload. A built-in reaction uses the enriched status to flip the local
 * chargeback row to its reversed state.
 *
 * @immutable
 */
class OrderChargebackReversed implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::ORDER_CHARGEBACK_REVERSED;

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
