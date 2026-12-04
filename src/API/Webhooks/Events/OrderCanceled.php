<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing an order being canceled at Vatly.
 *
 * The `order.canceled` webhook carries the full order payload including the
 * new `status` ("canceled"), so — unlike `order.paid` — no API enrichment is
 * needed: a built-in reaction only mirrors the status onto the local row.
 *
 * When payment recovery for an unpaid order is exhausted, the `object` carries
 * `cancellationReason: payment_failure`, surfaced here as
 * {@see self::$cancellationReason}.
 *
 * @immutable
 */
class OrderCanceled implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::ORDER_CANCELED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $orderId,
        public readonly string $status,
        public readonly bool $testmode,
        /**
         * Why the order was canceled, read straight from the delivery, or `null`
         * if absent.
         *
         * @see \Vatly\API\Types\CancellationReason
         */
        public readonly ?string $cancellationReason = null,
    ) {
        //
    }

    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            customerId: $webhook->object['customerId'] ?? '',
            orderId: $webhook->entityId,
            status: $webhook->object['status'] ?? 'canceled',
            testmode: $webhook->testmode,
            cancellationReason: $webhook->object['cancellationReason'] ?? null,
        ), $webhook);
    }
}
