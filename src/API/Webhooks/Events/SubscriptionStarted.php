<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\Subscription as ApiSubscription;
use Vatly\API\Types\Mandate;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\Concerns\ParsesWebhookMandate;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a subscription being started at Vatly.
 *
 * Built by the webhook event factory via a follow-up `GetSubscription` call
 * against the webhook's `entityId` (carrying the mandate summary). On a
 * transient API failure it falls back to the webhook payload, which itself
 * embeds the mandate inline — so the fallback stays non-lossy.
 *
 * @immutable
 */
class SubscriptionStarted implements WebhookEventInterface
{
    use ExposesWebhookPayload;
    use ParsesWebhookMandate;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_STARTED;

    public const DEFAULT_TYPE = 'default';

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly string $planId,
        public readonly string $type,
        public readonly string $name,
        public readonly int $quantity,
        public readonly bool $testmode,
        /**
         * Payment method on file at the time the webhook fires. `null` when
         * no mandate has bound yet — the API briefly returns `mandate: null`
         * for freshly-subscribed customers (see
         * {@see \Vatly\API\Types\Mandate::$maskedIdentifier}'s docblock).
         * The mandate's method + maskedIdentifier are atomically bound
         * together inside the Mandate object so listeners can't accidentally
         * mix old + new values.
         */
        public readonly ?Mandate $mandate = null,
    ) {
        //
    }

    /**
     * Build from the enriched API resource fetched by the webhook event factory.
     */
    public static function fromApiSubscription(ApiSubscription $subscription): self
    {
        return new self(
            customerId: $subscription->customerId ?? '',
            subscriptionId: $subscription->id,
            planId: $subscription->subscriptionPlanId,
            type: self::DEFAULT_TYPE,
            name: $subscription->name,
            quantity: $subscription->quantity,
            testmode: $subscription->testmode,
            mandate: $subscription->mandate,
        );
    }

    /**
     * Webhook-payload-only build (the factory's fallback when `GetSubscription`
     * enrichment fails, and a convenience for tests). The mandate is read from
     * the embedded `object.mandate` when present, falling back to `null` only
     * when the payload genuinely carries none.
     */
    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            customerId: $webhook->object['customerId'],
            subscriptionId: $webhook->entityId,
            planId: $webhook->object['subscriptionPlanId'],
            type: self::DEFAULT_TYPE,
            name: $webhook->object['name'],
            quantity: $webhook->object['quantity'],
            testmode: $webhook->testmode,
            mandate: self::mandateFromWebhookObject($webhook->object),
        ), $webhook);
    }
}
