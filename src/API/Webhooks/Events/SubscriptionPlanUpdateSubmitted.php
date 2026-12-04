<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\SubscriptionPlan as ApiSubscriptionPlan;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing an update to a subscription plan being **submitted** for review at Vatly.
 * The change is held as a pending update (`updateStatus: pending`) and does not
 * affect live checkouts until it is approved.
 *
 * The signed webhook `object` is the subscription plan — byte-identical to the
 * `GET /v1/subscription-plans/{id}` body — so {@see \Vatly\API\Webhooks\WebhookEventFactory}
 * hydrates the api-php resource straight from the payload and builds the event
 * via {@see self::fromApiSubscriptionPlan()}, with no follow-up API call.
 *
 * @immutable
 */
class SubscriptionPlanUpdateSubmitted implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_PLAN_UPDATE_SUBMITTED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $subscriptionPlanId,
        public readonly bool $testmode,
        public readonly ApiSubscriptionPlan $subscriptionPlan,
    ) {
        //
    }

    /**
     * Build from the api-php resource hydrated from the signed webhook payload.
     */
    public static function fromApiSubscriptionPlan(ApiSubscriptionPlan $subscriptionPlan): self
    {
        return new self(
            subscriptionPlanId: $subscriptionPlan->id,
            testmode: $subscriptionPlan->testmode,
            subscriptionPlan: $subscriptionPlan,
        );
    }
}
