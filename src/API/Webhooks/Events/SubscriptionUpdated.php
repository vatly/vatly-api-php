<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\Subscription as ApiSubscription;
use Vatly\API\Types\Money;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a subscription that changed **immediately** at Vatly — a
 * plan, price, interval or quantity change applied right away (not deferred to
 * the next cycle; that is {@see SubscriptionUpdateScheduled}).
 *
 * The webhook `object` is the subscription carrying its new values, so the
 * factory hydrates the api-php resource straight from the signed payload and
 * builds the event from it via {@see self::fromApiSubscription()}; the
 * envelope-only {@see self::fromWebhook()} is a lossless fallback / test helper.
 *
 * @immutable
 */
class SubscriptionUpdated implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_UPDATED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly string $planId,
        public readonly string $name,
        public readonly string $description,
        /**
         * Recurring price per billing cycle before taxes, after the change.
         */
        public readonly Money $basePrice,
        public readonly int $quantity,
        public readonly string $interval,
        public readonly int $intervalCount,
        public readonly bool $testmode,
    ) {
        //
    }

    /**
     * Build from the api-php resource hydrated from the signed webhook payload.
     */
    public static function fromApiSubscription(ApiSubscription $subscription): self
    {
        return new self(
            customerId: $subscription->customerId ?? '',
            subscriptionId: $subscription->id,
            planId: $subscription->subscriptionPlanId,
            name: $subscription->name,
            description: $subscription->description,
            basePrice: $subscription->basePrice,
            quantity: $subscription->quantity,
            interval: $subscription->interval,
            intervalCount: $subscription->intervalCount,
            testmode: $subscription->testmode,
        );
    }

    /**
     * Webhook-payload-only build (factory fallback and test convenience).
     */
    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            customerId: $webhook->object['customerId'],
            subscriptionId: $webhook->entityId,
            planId: $webhook->object['subscriptionPlanId'],
            name: $webhook->object['name'],
            description: $webhook->object['description'],
            basePrice: Money::createResourceFromApiResult($webhook->object['basePrice']),
            quantity: (int) $webhook->object['quantity'],
            interval: $webhook->object['interval'],
            intervalCount: (int) $webhook->object['intervalCount'],
            testmode: $webhook->testmode,
        ), $webhook);
    }
}
