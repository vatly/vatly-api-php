<?php

namespace Vatly\API\Types;

class TaxSummaryCollection
{
    /**
     * @var TaxSummaryItem[]
     */
    public readonly array $items;

    public function __construct(array $items)
    {
        $this->items = array_values(array_map(
            static fn ($item) => TaxSummaryItem::createResourceFromApiResult($item),
            $items,
        ));
    }

    public static function createResourceFromApiResult(array $value): TaxSummaryCollection
    {
        return new TaxSummaryCollection($value);
    }
}
