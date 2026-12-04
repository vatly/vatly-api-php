<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a `webhook.setup` verification call from Vatly.
 *
 * Vatly sends this signed delivery when a webhook endpoint is registered or its
 * URL changes, to confirm the endpoint is reachable. It uses the standard
 * webhook envelope (same signature, same `Vatly-Event-Id` header); `entityType`
 * is `webhook` and `object` is the (secret-free) endpoint config — which may be
 * empty or minimal. There is no enriched resource to fetch: consumers simply
 * acknowledge it with a `2xx` and take no event-specific action.
 *
 * Carries only the webhook envelope (mirroring {@see UnsupportedWebhookReceived}).
 *
 * @immutable
 */
class WebhookSetupReceived implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::WEBHOOK_SETUP;

    /**
     * @param array<string, mixed> $object
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $resource,
        public readonly string $eventName,
        public readonly string $entityType,
        public readonly string $entityId,
        public readonly bool $testmode,
        public readonly string $createdAt,
        public readonly array $object,
    ) {
        //
    }

    public static function fromWebhook(WebhookReceived $webhook): self
    {
        return self::withRawPayload(new self(
            id: $webhook->id,
            resource: $webhook->resource,
            eventName: $webhook->eventName,
            entityType: $webhook->entityType,
            entityId: $webhook->entityId,
            testmode: $webhook->testmode,
            createdAt: $webhook->createdAt,
            object: $webhook->object,
        ), $webhook);
    }
}
