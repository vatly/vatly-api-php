<?php

namespace Vatly\API\Endpoints;

use Vatly\API\Exceptions\ApiException;
use Vatly\API\Resources\Links\PaginationLinks;
use Vatly\API\Resources\Order;
use Vatly\API\Resources\OrderCollection;

/**
 * One customer's orders (`GET /v1/customers/{customerId}/orders`).
 *
 * @extends BaseEndpoint<Order, OrderCollection>
 */
class CustomerOrderEndpoint extends BaseEndpoint
{
    protected string $resourcePath = "customers_orders";

    protected function getResourceObject(): Order
    {
        return new Order($this->client);
    }

    protected function getResourcePageObject(int $count, PaginationLinks $links): OrderCollection
    {
        return new OrderCollection($this->client, $count, $links);
    }

    /**
     * @throws ApiException
     */
    public function pageForCustomerId(
        string $customerId,
        ?string $startingAfter = null,
        ?string $endingBefore = null,
        ?int $limit = null,
        array $parameters = []
    ): OrderCollection {
        $this->parentId = $customerId;

        return parent::rest_list($startingAfter, $endingBefore, $limit, $parameters);
    }
}
