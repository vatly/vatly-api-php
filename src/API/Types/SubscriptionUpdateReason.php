<?php

namespace Vatly\API\Types;

/**
 * Why a `subscription.updated` webhook was sent. More values may be added, so
 * treat an unknown one as a change of an unknown kind.
 */
class SubscriptionUpdateReason
{
    /**
     * A renewal payment was confirmed; `renewedAt` and `renewedUntil` moved.
     */
    public const RENEWED = "renewed";

    /**
     * A plan, price, interval or quantity change took effect immediately.
     */
    public const UPDATED_IMMEDIATELY = "updated_immediately";

    /**
     * A scheduled plan, price, interval or quantity change took effect at a renewal.
     */
    public const UPDATED_ON_RENEWAL = "updated_on_renewal";
}
