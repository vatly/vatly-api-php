<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a previously-canceled subscription being resumed at Vatly.
 *
 * The inverse of the cancellation events: where
 * {@see SubscriptionCanceledImmediately} / {@see SubscriptionCanceledWithGracePeriod}
 * stamp an end date onto the local record, a resume reaction clears it,
 * re-activating the derived state. Carries no mandate/plan changes — resume
 * doesn't touch billing — so it's built straight from the webhook payload
 * without an enriching API roundtrip.
 *
 * @immutable
 */
class SubscriptionResumed implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_RESUMED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly bool $testmode,
    ) {
        //
    }

    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            customerId: $webhook->object['customerId'],
            subscriptionId: $webhook->entityId,
            testmode: $webhook->testmode,
        ), $webhook);
    }
}
