<?php

namespace Vatly\API\Types;

class TaxSummaryItem
{
    public readonly TaxSummaryRate $taxRate;
    public readonly Money $amount;

    /**
     * @internal The SDK builds this from API responses; this constructor may gain arguments in any position.
     */
    public function __construct(TaxSummaryRate $taxRate, Money $amount)
    {
        $this->taxRate = $taxRate;
        $this->amount = $amount;
    }

    public static function createResourceFromApiResult($value): TaxSummaryItem
    {
        if (is_array($value)) {
            $value = (object) $value;
        }

        return new self(
            TaxSummaryRate::createResourceFromApiResult($value->taxRate),
            Money::createResourceFromApiResult($value->amount)
        );
    }
}
