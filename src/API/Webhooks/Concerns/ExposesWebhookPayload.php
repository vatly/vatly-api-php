<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Concerns;

use Vatly\API\Webhooks\Events\WebhookReceived;

/**
 * Implements {@see \Vatly\API\Webhooks\WebhookEventInterface} for the typed
 * webhook events.
 *
 * @internal Shared by the webhook event DTOs; not covered by semver.
 */
trait ExposesWebhookPayload
{
    /**
     * @var array<string, mixed>
     */
    private array $rawPayload = [];

    public function getEventName(): string
    {
        return static::VATLY_EVENT_NAME;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRawPayload(): array
    {
        return $this->rawPayload;
    }

    /**
     * @internal Set by WebhookEventFactory; not covered by semver.
     */
    public function setRawPayloadFromWebhook(WebhookReceived $webhook): void
    {
        $this->rawPayload = $webhook->getRawPayload();
    }

    private static function withRawPayload(self $event, WebhookReceived $webhook): self
    {
        $event->setRawPayloadFromWebhook($webhook);

        return $event;
    }
}
