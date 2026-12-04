<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Types\CheckoutStatus;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\Concerns\NormalizesWebhookMetadata;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a hosted checkout that expired without completion at Vatly.
 *
 * Built straight from the webhook payload: the `checkout.*` deliveries carry
 * the full Checkout resource (status, customerId, orderId, metadata) with no
 * sparse money/tax fields that would need a follow-up API GET — unlike orders
 * and subscriptions. This is a dispatched-only signal drivers consume for
 * receipts/analytics; no built-in reaction ships for it.
 *
 * @immutable
 */
class CheckoutExpired implements WebhookEventInterface
{
    use ExposesWebhookPayload;
    use NormalizesWebhookMetadata;

    public const VATLY_EVENT_NAME = WebhookEventName::CHECKOUT_EXPIRED;

    /**
     * @param array<string, mixed>|null $metadata
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $checkoutId,
        public readonly ?string $customerId,
        public readonly ?string $orderId,
        public readonly string $status,
        public readonly bool $testmode,
        public readonly ?array $metadata = null,
    ) {
        //
    }

    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            checkoutId: $webhook->entityId,
            customerId: $webhook->object['customerId'] ?? null,
            orderId: $webhook->object['orderId'] ?? null,
            status: $webhook->object['status'] ?? CheckoutStatus::STATUS_EXPIRED,
            testmode: $webhook->testmode,
            metadata: self::normalizeMetadata($webhook->object['metadata'] ?? null),
        ), $webhook);
    }
}
