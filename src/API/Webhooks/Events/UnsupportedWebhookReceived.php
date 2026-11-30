<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

/**
 * Event representing an unsupported/unknown webhook event from Vatly.
 *
 * @immutable
 */
class UnsupportedWebhookReceived
{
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
        return new self(
            id: $webhook->id,
            resource: $webhook->resource,
            eventName: $webhook->eventName,
            entityType: $webhook->entityType,
            entityId: $webhook->entityId,
            testmode: $webhook->testmode,
            createdAt: $webhook->createdAt,
            object: $webhook->object,
        );
    }
}
