<?php

declare(strict_types=1);

namespace Vatly\API\Webhooks\Events;

use Vatly\API\Resources\OneOffProduct as ApiOneOffProduct;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Concerns\ExposesWebhookPayload;
use Vatly\API\Webhooks\WebhookEventInterface;

/**
 * Event representing a one-off product being **archived** — taken out of the sellable catalogue.
 * It is hidden from listings and refused by new checkouts; `archivedAt` is now
 * non-null.
 *
 * The signed webhook `object` is the one-off product — byte-identical to the
 * `GET /v1/one-off-products/{id}` body — so {@see \Vatly\API\Webhooks\WebhookEventFactory}
 * hydrates the api-php resource straight from the payload and builds the event
 * via {@see self::fromApiOneOffProduct()}, with no follow-up API call.
 *
 * @immutable
 */
class OneOffProductArchived implements WebhookEventInterface
{
    use ExposesWebhookPayload;

    public const VATLY_EVENT_NAME = WebhookEventName::ONE_OFF_PRODUCT_ARCHIVED;

    /**
     * @internal Build events with WebhookEventFactory or the static from*() constructors; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $oneOffProductId,
        public readonly bool $testmode,
        public readonly ApiOneOffProduct $oneOffProduct,
    ) {
        //
    }

    /**
     * Build from the api-php resource hydrated from the signed webhook payload.
     */
    public static function fromApiOneOffProduct(ApiOneOffProduct $oneOffProduct): self
    {
        return new self(
            oneOffProductId: $oneOffProduct->id,
            testmode: $oneOffProduct->testmode,
            oneOffProduct: $oneOffProduct,
        );
    }
}
