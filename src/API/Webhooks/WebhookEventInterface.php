<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks;

/**
 * Every event {@see WebhookEventFactory} returns, typed or not.
 *
 * To handle an event this version of the SDK does not type yet, match on this
 * interface and the event name, not on `UnsupportedWebhookReceived`:
 *
 * ```php
 * if ($event instanceof WebhookEventInterface && $event->getEventName() === 'refund.created') {
 *     $object = $event->getRawPayload()['object'];
 * }
 * ```
 *
 * When a later 1.x release adds a class for that event, the check keeps matching.
 *
 * Only the SDK implements this interface; implementing it yourself is not
 * covered by semver, so methods may be added in a minor release.
 */
interface WebhookEventInterface
{
    /**
     * The webhook's event name, such as `order.paid`.
     */
    public function getEventName(): string;

    /**
     * The webhook as Vatly sent it: the decoded envelope (`id`, `eventName`,
     * `entityType`, `entityId`, `testmode`, `createdAt`) with the resource under
     * `object`. Empty for an event that was not built from a webhook.
     *
     * @return array<string, mixed>
     */
    public function getRawPayload(): array;
}
