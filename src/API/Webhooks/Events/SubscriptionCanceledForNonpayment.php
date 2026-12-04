<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use DateTimeImmutable;
use DateTimeInterface;
use Vatly\API\Types\CancellationReason;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a subscription being canceled because payment recovery for
 * a failed renewal was exhausted (a hard cancellation, like
 * {@see SubscriptionCanceledImmediately}, but merchant-initiated vs.
 * nonpayment-initiated).
 *
 * The webhook `object` is the Subscription carrying
 * `cancellationReason: payment_failure`, surfaced here as {@see self::$cancellationReason}.
 *
 * @immutable
 */
class SubscriptionCanceledForNonpayment implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_CANCELED_FOR_NONPAYMENT;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly DateTimeInterface $endsAt,
        public readonly bool $testmode,
        /**
         * Why the subscription was canceled — `payment_failure` for this event.
         *
         * @see CancellationReason
         */
        public readonly string $cancellationReason = CancellationReason::PAYMENT_FAILURE,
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
            cancellationReason: $webhook->object['cancellationReason'] ?? CancellationReason::PAYMENT_FAILURE,
        ), $webhook);
    }
}
