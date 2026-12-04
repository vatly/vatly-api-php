<?php

namespace Vatly\API\Resources;

use Vatly\API\Exceptions\ApiException;
use Vatly\API\Resources\Links\RefundLinks;
use Vatly\API\Types\Money;
use Vatly\API\Types\RefundStatus;
use Vatly\API\Types\TaxSummaryCollection;

class Refund extends BaseResource
{
    /**
     * @example refund_78b146a7de7d417e9d68d7e6ef193d18
     */
    public string $id;

    /**
     * @example refund
     */
    public string $resource;

    /**
     * @example 2023-08-11T10:48:51+02:00
     */
    public string $createdAt;

    public bool $testmode;

    /** @see RefundStatus */
    public string $status;

    public Money $total;

    public Money $subtotal;

    public TaxSummaryCollection $taxSummary;

    public string $customerId;

    /**
     * @var RefundLine[]|array
     */
    public array $lines;

    public RefundLinks $links;

    /**
     * The associated order ID created from this refund
     * @example order_66fc8a40718b46bea50f1a25f456d243
     */
    public ?string $orderId = null;

    /**
     * The associated original refund ID from which this refund was created
     * @example order_66fc8a40718b46bea50f1a25f456d242
     */
    public string $originalOrderId;

    /**
     * The `metadata` sent when the refund was created: an object of string
     * values, or `null` when none was sent (including refunds created before
     * Vatly stored refund metadata, and older responses without the key). PHP
     * turns a numeric key such as `"0"` into an integer key.
     *
     * @var array<array-key, string>|null
     * @example ["ticketId" => "SUPPORT-12345"]
     */
    public ?array $metadata = null;

    public function lines(): RefundLineCollection
    {
        return ResourceFactory::createCursorResourceCollection(
            $this->apiClient,
            $this->lines,
            RefundLine::class,
            null,
            RefundLineCollection::class,
        );
    }

    /**
     * Cancel this refund, if it has not been processed yet.
     *
     * @throws ApiException
     */
    public function cancel(): void
    {
        $this->apiClient->orderRefunds->cancelRefundForOrderId($this->originalOrderId, $this->id);
    }
}
