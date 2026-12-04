<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks;

/**
 * Represents a parsed and verified incoming webhook payload from Vatly.
 *
 * @see \Vatly\API\Resources\WebhookEvent
 */
class WebhookPayload
{
    /**
     * Unique webhook event ID.
     *
     * @example webhook_event_Qk8pRtSvWm2NjLhYcZaE
     */
    public readonly string $id;

    /**
     * Resource type identifier.
     *
     * @example webhook_event
     */
    public readonly string $resource;

    /**
     * Name of the event that triggered this webhook.
     *
     * @see \Vatly\API\Types\WebhookEventName
     * @example order.paid
     */
    public readonly string $eventName;

    /**
     * Type of the resource this event relates to.
     *
     * @example order
     */
    public readonly string $entityType;

    /**
     * ID of the resource this event relates to.
     *
     * @example order_Hn5xWqVfKm8RjTgYbUcP
     */
    public readonly string $entityId;

    /**
     * The full resource payload at the time of the event.
     *
     * @var object|null
     */
    public readonly ?object $object;

    /**
     * @example 2023-08-11T10:48:51+02:00
     */
    public readonly string $createdAt;

    public readonly bool $testmode;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        string $id,
        string $resource,
        string $eventName,
        string $entityType,
        string $entityId,
        bool $testmode,
        string $createdAt,
        ?object $object = null,
        private readonly array $rawPayload = [],
    ) {
        $this->id = $id;
        $this->resource = $resource;
        $this->eventName = $eventName;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->object = $object;
        $this->testmode = $testmode;
        $this->createdAt = $createdAt;
    }

    /**
     * The webhook exactly as Vatly sent it, decoded to arrays, or `[]` when this
     * payload was not built by {@see Webhook::parse()}.
     *
     * @return array<string, mixed>
     */
    public function getRawPayload(): array
    {
        return $this->rawPayload;
    }
}
