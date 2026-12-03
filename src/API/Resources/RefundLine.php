<?php

namespace Vatly\API\Resources;

use Vatly\API\Types\Money;
use Vatly\API\Types\TaxSummaryCollection;

class RefundLine extends BaseResource
{
    /**
     * @example refund_item_2a46f4c01d3b47979f4d7b3f58c98be7
     */
    public string $id;

    /**
     * @example refundline
     */
    public string $resource;

    /**
     * @example Refund for PDF Book
     */
    public string $description;

    public int $quantity;

    public Money $basePrice;

    public Money $total;

    public Money $subtotal;

    public TaxSummaryCollection $taxes;

    /**
     * The id of the line on the original order that this refund line reverses:
     * the `itemId` a partial refund was requested for. Null only when an older
     * response leaves the key out.
     *
     * @example order_item_Jk4pQrSvWm8NjLhYbUcP
     */
    public ?string $originalOrderLineId = null;

    /**
     * The `productType` of the original order line, such as `one_off_product`,
     * `subscription_plan` or `subscription`. Carried as the raw API string:
     * new values may appear.
     *
     * @example one_off_product
     */
    public ?string $productType = null;

    /**
     * The `productId` of the original order line. Null when that line has no
     * product.
     *
     * @example one_off_product_Hn5xWqVfKm8RjTgYbUcP
     */
    public ?string $productId = null;
}
