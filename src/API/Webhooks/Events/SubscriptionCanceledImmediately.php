<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use DateTimeImmutable;
use DateTimeInterface;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a subscription being canceled immediately at Vatly.
 *
 * The `object` carries `cancellationReason: merchant_request`, surfaced here as
 * {@see self::$cancellationReason}.
 *
 * @immutable
 */
class SubscriptionCanceledImmediately implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_CANCELED_IMMEDIATELY;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly DateTimeInterface $endsAt,
        public readonly bool $testmode,
        /**
         * Why the subscription was canceled, read straight from the delivery, or
         * `null` if absent. Typically `merchant_request` for this event.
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
            customerId: $webhook->object['customerId'],
            subscriptionId: $webhook->entityId,
            endsAt: new DateTimeImmutable($webhook->createdAt),
            testmode: $webhook->testmode,
            cancellationReason: $webhook->object['cancellationReason'] ?? null,
        ), $webhook);
    }
}
