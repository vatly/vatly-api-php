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
 * Event representing a subscription's billing details — most importantly the
 * payment method on file — being updated at Vatly.
 *
 * Fired when a customer completes the hosted "update billing" flow (or the
 * mandate otherwise changes server-side). Built by the webhook event factory
 * via a follow-up `GetSubscription` call against the webhook's `entityId` (the
 * fresh mandate summary). On a transient API failure it falls back to the
 * webhook payload, which embeds the mandate inline — so the fallback stays
 * non-lossy.
 *
 * This is the companion to {@see SubscriptionStarted}: `started` captures the
 * initial mandate, this event keeps it current. Without it, a mandate
 * persisted at subscription start goes stale the moment the customer switches
 * cards or payment methods.
 *
 * @immutable
 */
class SubscriptionBillingUpdated implements WebhookEventInterface
{
    use ExposesWebhookPayload;
    use ParsesWebhookMandate;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_BILLING_UPDATED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly string $planId,
        public readonly string $name,
        public readonly int $quantity,
        public readonly bool $testmode,
        /**
         * Payment method on file after the update. `null` when enrichment fell
         * back to the webhook payload and it carried no mandate — consumers
         * should leave the stored mandate untouched rather than wiping it. The
         * mandate's method + maskedIdentifier are atomically bound together
         * inside the Mandate object so listeners can't mix old + new values.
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
            name: $subscription->name,
            quantity: $subscription->quantity,
            testmode: $subscription->testmode,
            mandate: $subscription->mandate,
        );
    }

    /**
     * Webhook-payload-only build, used when API enrichment fails. Reads the
     * mandate — the whole point of this event — from the embedded
     * `object.mandate` when present, so a transient `GetSubscription` failure
     * no longer drops the new payment method; it falls back to `null` only when
     * the payload carries no mandate, leaving the stored one untouched.
     */
    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            customerId: $webhook->object['customerId'],
            subscriptionId: $webhook->entityId,
            planId: $webhook->object['subscriptionPlanId'],
            name: $webhook->object['name'],
            quantity: $webhook->object['quantity'],
            testmode: $webhook->testmode,
            mandate: self::mandateFromWebhookObject($webhook->object),
        ), $webhook);
    }
}
