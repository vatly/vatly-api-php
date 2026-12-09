<?php

namespace Vatly\API\Resources;

use Vatly\API\Exceptions\ApiException;
use Vatly\API\Resources\Links\CustomerLinks;

class Customer extends BaseResource
{
    /**
     * @example customer_78b146a7de7d417e9d68d7e6ef193d18
     */
    public string $id;

    /**
     * @example customer
     */
    public string $resource;

    public ?string $email = null;

    /**
     * Customer's display / account-holder name. This is an identity field for
     * communication (dunning emails, dashboard) — distinct from, and with no
     * effect on, the billing name on invoices.
     */
    public ?string $name = null;

    public ?string $createdAt = null;

    public bool $testmode;

    /**
     * Your custom metadata: string values keyed by string, or `null` when none
     * was set. PHP turns a numeric key such as `"0"` into an integer key.
     *
     * @var array<array-key, string>|null
     * @example ["order_id" => "123456"]
     */
    public ?array $metadata = null;

    public CustomerLinks $links;

    /**
     * Update this customer's identity fields (`name`, `email`). Billing-address
     * details are not editable here.
     *
     * @throws ApiException
     */
    public function update(array $data = []): Customer
    {
        return $this->apiClient->customers->update($this->id, $data);
    }

    /**
     * @throws ApiException
     */
    public function subscriptions(): SubscriptionCollection
    {
        return $this->apiClient->customerSubscriptions->pageForCustomerId($this->id);
    }

    /**
     * The first page of this customer's orders, newest first.
     *
     * @throws ApiException
     */
    public function orders(): OrderCollection
    {
        return $this->apiClient->customerOrders->pageForCustomerId($this->id);
    }

    /**
     * @throws ApiException
     */
    public function subscription(string $subscriptionId, array $parameters = []): Subscription
    {
        return $this->apiClient->customerSubscriptions->getForCustomerId($this->id, $subscriptionId, $parameters);
    }
}
