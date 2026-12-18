<?php

declare(strict_types=1);

namespace Vatly\API\Types;

/**
 * The changes to a subscription plan that take effect once its submitted
 * update is approved (`pendingUpdates`). Only the fields that differ from the
 * live plan are set; a `null` field is not changing.
 *
 * @immutable
 */
class PendingSubscriptionPlanUpdate
{
    /**
     * @internal The SDK builds this from API responses; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $description = null,
        public readonly ?Money $basePrice = null,
        /**
         * @example year
         */
        public readonly ?string $interval = null,
        public readonly ?int $intervalCount = null,
        /**
         * @example saas
         */
        public readonly ?string $productType = null,
        /**
         * `exclusive` or `inclusive` ({@see TaxBehavior}).
         *
         * @example inclusive
         */
        public readonly ?string $taxBehavior = null,
    ) {
        //
    }

    /**
     * @param object|array<string, mixed> $value
     */
    public static function createResourceFromApiResult($value): self
    {
        $value = (array) $value;

        return new self(
            name: $value['name'] ?? null,
            description: $value['description'] ?? null,
            basePrice: isset($value['basePrice']) ? Money::createResourceFromApiResult($value['basePrice']) : null,
            interval: $value['interval'] ?? null,
            intervalCount: isset($value['intervalCount']) ? (int) $value['intervalCount'] : null,
            productType: $value['productType'] ?? null,
            taxBehavior: $value['taxBehavior'] ?? null,
        );
    }
}
