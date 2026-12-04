<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use DateTimeImmutable;
use DateTimeInterface;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a canceled subscription whose grace period has now run out.
 *
 * The terminal transition after {@see SubscriptionCanceledWithGracePeriod}: the
 * grace-period clock reached `endsAt` and the subscription is now fully ended.
 * This direct event lets local state flip atomically and removes a class of
 * "the cron is late so the state is wrong" bugs.
 *
 * A grace-period-completed reaction stamps the actual `endsAt` onto the local
 * row. In the happy path the cancellation already stamped the scheduled end so
 * this is an idempotent re-write, but it self-heals a missed/out-of-order
 * cancellation webhook (which would otherwise leave `endsAt` null and the
 * subscription looking active forever) and corrects any drift between the
 * scheduled and actual end. No driver-specific terminal status is synthesized —
 * Vatly has no `fully_ended` status to mirror — so this event is still
 * dispatched for consumers that want to flip such a flag of their own.
 *
 * @immutable
 */
class SubscriptionCancellationGracePeriodCompleted implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::SUBSCRIPTION_CANCELLATION_GRACE_PERIOD_COMPLETED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $customerId,
        public readonly string $subscriptionId,
        public readonly DateTimeInterface $endsAt,
        public readonly bool $testmode,
    ) {
        //
    }

    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            customerId: $webhook->object['customerId'] ?? '',
            subscriptionId: $webhook->entityId,
            endsAt: new DateTimeImmutable($webhook->object['endedAt'] ?? $webhook->createdAt),
            testmode: $webhook->testmode,
        ), $webhook);
    }
}
