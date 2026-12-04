<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing an unsupported/unknown webhook event from Vatly.
 *
 * @immutable
 */
class UnsupportedWebhookReceived implements WebhookEventInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $rawPayload = [];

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
        $event = new self(
            id: $webhook->id,
            resource: $webhook->resource,
            eventName: $webhook->eventName,
            entityType: $webhook->entityType,
            entityId: $webhook->entityId,
            testmode: $webhook->testmode,
            createdAt: $webhook->createdAt,
            object: $webhook->object,
        );

        $event->rawPayload = $webhook->getRawPayload();

        return $event;
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    /**
     * The webhook as Vatly sent it, with the resource under `object`.
     *
     * @return array<string, mixed>
     */
    public function getRawPayload(): array
    {
        return $this->rawPayload !== [] ? $this->rawPayload : [
            'id' => $this->id,
            'resource' => $this->resource,
            'eventName' => $this->eventName,
            'entityType' => $this->entityType,
            'entityId' => $this->entityId,
            'testmode' => $this->testmode,
            'createdAt' => $this->createdAt,
            'object' => $this->object,
        ];
    }
}
