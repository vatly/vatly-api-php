<?php

namespace Vatly\API\Types;

class TaxSummaryRate
{
    public readonly string $name;
    public readonly float $percentage;
    public readonly float $taxablePercentage;

    /**
     * @internal The SDK builds this from API responses; this constructor may gain arguments in any position.
     */
    public function __construct(string $name, float $percentage, float $taxablePercentage)
    {
        $this->name = $name;
        $this->percentage = $percentage;
        $this->taxablePercentage = $taxablePercentage;
    }

    public static function createResourceFromApiResult($value): TaxSummaryRate
    {
        if (is_array($value)) {
            $value = (object) $value;
        }

        return new self(
            $value->name,
            $value->percentage,
            $value->taxablePercentage
        );
    }
}
