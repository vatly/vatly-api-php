<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a raw webhook call received from Vatly.
 *
 * Mirrors the wire shape returned by {@see \Vatly\API\Webhooks\Webhook::parse()}
 * — see {@see \Vatly\API\Webhooks\WebhookPayload}. The `object` field is
 * converted from the upstream stdClass to a deep array so consumers can use
 * array access (`$webhook->object['customerId']`) without juggling
 * property/array syntax.
 *
 * @immutable
 */
class WebhookReceived implements WebhookEventInterface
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
        private readonly array $rawPayload = [],
    ) {
        //
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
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

    /**
     * Get the customer ID from the webhook payload, if present.
     */
    public function getCustomerId(): ?string
    {
        return $this->object['customerId'] ?? null;
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    /**
     * The webhook as Vatly sent it, with the resource under `object`. Fields
     * this class doesn't declare, such as `reason` or `links`, are only here.
     * Rebuilt from the declared fields when the webhook did not come from
     * {@see \Vatly\API\Webhooks\Webhook::parse()}.
     *
     * @return array<string, mixed>
     */
    public function getRawPayload(): array
    {
        return $this->rawPayload !== [] ? $this->rawPayload : $this->toArray();
    }
}
