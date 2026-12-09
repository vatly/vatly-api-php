<?php

namespace Vatly\Tests\Endpoints;

use Vatly\API\Resources\Customer;
use Vatly\API\Resources\CustomerCollection;
use Vatly\API\Resources\Order;
use Vatly\API\Resources\OrderCollection;
use Vatly\API\Types\PortalSession;
use Vatly\API\VatlyApiClient;

class CustomersEndpointTest extends BaseEndpointTest
{
    /** @test */
    public function it_can_create_a_customer(): void
    {
        $responseBodyArray = [
            'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18',
            'resource' => 'customer',
            'email' => 'testcustomer@dummy.com',
            'name' => 'John Doe',
            'createdAt' => '2020-01-01T00:00:00+00:00',
            'testmode' => true,
            'metadata' => [
                'customer_id' => '123456',
            ],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL. '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'type' => 'application/hal+json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        /** @var Customer $customer */
        $customer = $this->client->customers->create([
            'email' => 'testcustomer@dummy.com',
            'name' => 'John Doe',
            'metadata' => [
                'customer_id' => '123456',
            ],
        ]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL."/customers",
            [],
            '{"email":"testcustomer@dummy.com","name":"John Doe","metadata":{"customer_id":"123456"}}'
        );

        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d18', $customer->id);
        $this->assertEquals('customer', $customer->resource);
        $this->assertEquals('testcustomer@dummy.com', $customer->email);
        $this->assertEquals('John Doe', $customer->name);
        $this->assertEquals('2020-01-01T00:00:00+00:00', $customer->createdAt);
        $this->assertTrue($customer->testmode);
        $this->assertEquals(['customer_id' => '123456'], (array) $customer->metadata);
        $this->assertEquals(self::API_ENDPOINT_URL. '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18', $customer->links->self->href);
        $this->assertEquals('application/hal+json', $customer->links->self->type);
    }

    /** @test */
    public function it_creates_customer_with_minimal_data(): void
    {
        $responseBodyArray = [
            'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18',
            'resource' => 'customer',
            'createdAt' => '2020-01-01T00:00:00+00:00',
            'testmode' => true,
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL. '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'type' => 'application/hal+json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        /** @var Customer $customer */
        $customer = $this->client->customers->create([
            'email' => 'testcustomer@dummy.com',
        ]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL."/customers",
            [],
            '{"email":"testcustomer@dummy.com"}'
        );

        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d18', $customer->id);
        $this->assertEquals('customer', $customer->resource);
        $this->assertEquals('2020-01-01T00:00:00+00:00', $customer->createdAt);
        $this->assertTrue($customer->testmode);
        $this->assertEquals(self::API_ENDPOINT_URL. '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18', $customer->links->self->href);
        $this->assertEquals('application/hal+json', $customer->links->self->type);
        $this->assertNull($customer->email);
        $this->assertNull($customer->metadata);
    }

    /** @test */
    public function it_punycodes_the_email_domain_before_sending(): void
    {
        $responseBodyArray = [
            'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18',
            'resource' => 'customer',
            'email' => 'user@xn--mnchen-3ya.de',
            'createdAt' => '2020-01-01T00:00:00+00:00',
            'testmode' => true,
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'type' => 'application/hal+json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $this->client->customers->create([
            'email' => 'user@münchen.de',
        ]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL . '/customers',
            [],
            '{"email":"user@xn--mnchen-3ya.de"}'
        );
    }

    /** @test */
    public function it_can_get_a_customer(): void
    {
        $responseBodyArray = [
            'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18',
            'resource' => 'customer',
            'email' => 'testcustomer@dummy.com',
            'createdAt' => '2020-01-01T00:00:00+00:00',
            'testmode' => true,
            'metadata' => [
                'customer_id' => '123456',
            ],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'type' => 'application/hal+json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        /** @var Customer $customer */
        $customer = $this->client->customers->get('customer_78b146a7de7d417e9d68d7e6ef193d18');

        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d18', $customer->id);
        $this->assertEquals('customer', $customer->resource);
        $this->assertEquals('testcustomer@dummy.com', $customer->email);
    }

    /** @test */
    public function it_can_update_a_customer(): void
    {
        $customerId = 'customer_78b146a7de7d417e9d68d7e6ef193d18';

        $this->httpClient->setSendReturnObjectFromArray([
            'id' => $customerId,
            'resource' => 'customer',
            'email' => 'new.email@example.com',
            'name' => 'Jane Doe',
            'createdAt' => '2020-01-01T00:00:00+00:00',
            'testmode' => true,
            'metadata' => null,
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/customers/'.$customerId,
                    'type' => 'application/hal+json',
                ],
            ],
        ]);

        /** @var Customer $customer */
        $customer = $this->client->customers->update($customerId, [
            'name' => 'Jane Doe',
            'email' => 'new.email@example.com',
        ]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_PATCH,
            self::API_ENDPOINT_URL.'/customers/'.$customerId,
            [],
            '{"name":"Jane Doe","email":"new.email@example.com"}'
        );

        $this->assertEquals('Jane Doe', $customer->name);
        $this->assertEquals('new.email@example.com', $customer->email);
    }

    /** @test */
    public function it_can_update_a_customer_from_a_resource_instance(): void
    {
        $customerId = 'customer_78b146a7de7d417e9d68d7e6ef193d18';

        $customer = new Customer($this->client);
        $customer->id = $customerId;

        $this->httpClient->setSendReturnObjectFromArray([
            'id' => $customerId,
            'resource' => 'customer',
            'name' => null,
            'testmode' => true,
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/customers/'.$customerId,
                    'type' => 'application/hal+json',
                ],
            ],
        ]);

        /** @var Customer $updated */
        $updated = $customer->update(['name' => null]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_PATCH,
            self::API_ENDPOINT_URL.'/customers/'.$customerId,
            [],
            '{"name":null}'
        );

        $this->assertNull($updated->name);
    }

    /** @test */
    public function can_get_customers_list(): void
    {
        $responseBodyArray = [
            'count' => 2,
            'data' => [
                [
                    'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'resource' => 'customer',
                    'email' => 'testcustomer@dummy.com',
                    'createdAt' => '2020-01-01T00:00:00+00:00',
                    'testmode' => true,
                    'metadata' => [
                        'customer_id' => '123456',
                    ],
                    'links' => [
                        'self' => [
                            'href' => self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18',
                            'type' => 'application/hal+json',
                        ],
                    ],
                ],
                [
                    'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d19',
                    'resource' => 'customer',
                    'email' => 'johndoe@example.com',
                    'createdAt' => '2020-01-01T00:00:00+00:00',
                    'testmode' => true,
                    'metadata' => null,
                    'links' => [
                        'self' => [
                            'href' => self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d19',
                            'type' => 'application/hal+json',
                        ],
                    ],
                ],
            ],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL . '/customers',
                    'type' => 'application/hal+json',
                ],
                'next' => [
                    'href' => self::API_ENDPOINT_URL . '/customers?startingAfter=customer_78b146a7de7d417e9d68d7e6ef193d19',
                    'type' => 'application/hal+json',
                ],
                'prev' => [
                    'href' => self::API_ENDPOINT_URL . '/customers?endingBefore=customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'type' => 'application/hal+json',
                ],
            ],

        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        /** @var CustomerCollection $customers */
        $customers = $this->client->customers->page();

        $this->assertEquals(2, $customers->count);
        $this->assertEquals(self::API_ENDPOINT_URL . '/customers', $customers->links->self->href);
        $this->assertEquals('application/hal+json', $customers->links->self->type);

        $customer1 = $customers[0];
        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d18', $customer1->id);
        $this->assertEquals('customer', $customer1->resource);
        $this->assertEquals('testcustomer@dummy.com', $customer1->email);

        $customer2 = $customers[1];
        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d19', $customer2->id);
        $this->assertEquals('customer', $customer2->resource);
        $this->assertEquals('johndoe@example.com', $customer2->email);

        $this->assertEquals(self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d18', $customer1->links->self->href);
        $this->assertEquals(self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d19', $customer2->links->self->href);
        $this->assertEquals(self::API_ENDPOINT_URL . '/customers?startingAfter=customer_78b146a7de7d417e9d68d7e6ef193d19', $customers->links->next->href);
        $this->assertEquals(self::API_ENDPOINT_URL . '/customers?endingBefore=customer_78b146a7de7d417e9d68d7e6ef193d18', $customers->links->prev->href);
    }

    /** @test */
    public function can_get_next_page():void
    {
        $responseBodyArrayCollection = [
            [
                'count' => 1,
                'data' => [
                    ['id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18', 'resource' => 'customer'],
                ],
                'links' => [
                    'self' => [
                        'href' => self::API_ENDPOINT_URL . '/customers',
                        'type' => 'application/hal+json',
                    ],
                    'next' => [
                        'href' => self::API_ENDPOINT_URL . '/customers?startingAfter=customer_78b146a7de7d417e9d68d7e6ef193d18',
                        'type' => 'application/hal+json',
                    ],
                    'prev' => [
                        'href' => self::API_ENDPOINT_URL . '/customers?endingBefore=customer_previous_id',
                        'type' => 'application/hal+json',
                    ],
                ],
            ],
            [
                'count' => 1,
                'data' => [
                    [
                        'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d19',
                        'resource' => 'customer',
                        'email' => 'me@me.com',
                        'createdAt' => '2020-01-01T00:00:00+00:00',
                        'testmode' => true,
                        'metadata' => null,
                        'links' => [
                            'self' => [
                                'href' => self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d19',
                                'type' => 'application/hal+json',
                            ],
                        ],
                    ],
                ],
                'links' => [
                    'self' => [
                        'href' => self::API_ENDPOINT_URL . '/customers?startingAfter=customer_78b146a7de7d417e9d68d7e6ef193d18',
                        'type' => 'application/hal+json',
                    ],
                    'next' => null,
                    'prev' => [
                        'href' => self::API_ENDPOINT_URL . '/customers?endingBefore=customer_78b146a7de7d417e9d68d7e6ef193d18',
                        'type' => 'application/hal+json',
                    ],
                ],
            ],
        ];

        $this->httpClient->setSendReturnCollectionFromArray($responseBodyArrayCollection);

        /** @var CustomerCollection $customers */
        $customers = $this->client->customers->page();

        /** @var CustomerCollection $nextCustomers */
        $nextCustomers = $customers->next();

        $this->assertWasSent(
            VatlyApiClient::HTTP_GET,
            self::API_ENDPOINT_URL . '/customers?startingAfter=customer_78b146a7de7d417e9d68d7e6ef193d18',
            [],
            null,
        );

        $customer = $nextCustomers[0];

        $this->assertEquals(1, $nextCustomers->count);
        $this->assertEquals(self::API_ENDPOINT_URL . '/customers?startingAfter=customer_78b146a7de7d417e9d68d7e6ef193d18', $nextCustomers->links->self->href);
        $this->assertEquals('application/hal+json', $nextCustomers->links->self->type);
        $this->assertNull($nextCustomers->next());

        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d19', $customer->id);
        $this->assertEquals('customer', $customer->resource);
        $this->assertEquals('me@me.com', $customer->email);
        $this->assertEquals('2020-01-01T00:00:00+00:00', $customer->createdAt);
        $this->assertTrue($customer->testmode);
        $this->assertEquals(null, $customer->metadata);
        $this->assertEquals(self::API_ENDPOINT_URL . '/customers/customer_78b146a7de7d417e9d68d7e6ef193d19', $customer->links->self->href);
        $this->assertEquals('application/hal+json', $customer->links->self->type);
    }

    /** @test */
    public function it_can_look_up_customers_by_email(): void
    {
        $this->httpClient->setSendReturnObjectFromArray([
            'count' => 1,
            'data' => [
                [
                    'id' => 'customer_78b146a7de7d417e9d68d7e6ef193d18',
                    'resource' => 'customer',
                    'email' => 'john.doe@example.com',
                    'name' => 'John Doe',
                    'createdAt' => '2020-01-01T00:00:00+00:00',
                    'testmode' => true,
                    'metadata' => null,
                    'links' => [
                        'self' => [
                            'href' => self::API_ENDPOINT_URL.'/customers/customer_78b146a7de7d417e9d68d7e6ef193d18',
                            'type' => 'application/hal+json',
                        ],
                    ],
                ],
            ],
            'links' => [
                'self' => ['href' => self::API_ENDPOINT_URL.'/customers?email=john.doe%40example.com', 'type' => 'application/hal+json'],
                'next' => null,
                'prev' => null,
            ],
        ]);

        $customers = $this->client->customers->listByEmail('john.doe@example.com');

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_GET,
            self::API_ENDPOINT_URL.'/customers?email=john.doe%40example.com',
            [],
            null
        );

        $this->assertInstanceOf(CustomerCollection::class, $customers);
        $this->assertEquals(1, $customers->count);
        $this->assertEquals('customer_78b146a7de7d417e9d68d7e6ef193d18', $customers[0]->id);
        $this->assertEquals('john.doe@example.com', $customers[0]->email);
    }

    /** @test */
    public function it_can_create_a_portal_session_with_a_return_url(): void
    {
        $customerId = 'customer_7kBmRtPvXw2NjLhYcZaE';

        $this->httpClient->setSendReturnObjectFromArray([
            'url' => 'https://billing.vatly.com/authenticate?credential=abc',
            'expiresAt' => '2026-09-01T12:15:00Z',
            'returnUrl' => 'https://merchant.example/account/billing',
        ]);

        $session = $this->client->customers->createPortalSession($customerId, [
            'returnUrl' => 'https://merchant.example/account/billing',
        ]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL.'/customers/'.$customerId.'/portal-sessions',
            [],
            '{"returnUrl":"https://merchant.example/account/billing"}'
        );

        $this->assertInstanceOf(PortalSession::class, $session);
        $this->assertEquals('https://billing.vatly.com/authenticate?credential=abc', $session->url);
        $this->assertEquals('2026-09-01T12:15:00Z', $session->expiresAt);
        $this->assertEquals('https://merchant.example/account/billing', $session->returnUrl);
    }

    /** @test */
    public function it_can_create_a_portal_session_without_a_body(): void
    {
        $customerId = 'customer_7kBmRtPvXw2NjLhYcZaE';

        $this->httpClient->setSendReturnObjectFromArray([
            'url' => 'https://billing.vatly.com/authenticate?credential=abc',
            'expiresAt' => '2026-09-01T12:15:00Z',
            'returnUrl' => null,
        ]);

        $session = $this->client->customers->createPortalSession($customerId);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL.'/customers/'.$customerId.'/portal-sessions',
            [],
            null
        );

        $this->assertInstanceOf(PortalSession::class, $session);
        $this->assertEquals('https://billing.vatly.com/authenticate?credential=abc', $session->url);
        $this->assertNull($session->returnUrl);
    }

    /** @test */
    public function can_page_a_customers_orders(): void
    {
        $customerId = 'customer_78b146a7de7d417e9d68d7e6ef193d18';

        $this->httpClient->setSendReturnObjectFromArray([
            'count' => 1,
            'data' => [
                ['id' => 'order_123', 'resource' => 'order', 'customerId' => $customerId, 'status' => 'paid'],
            ],
            'links' => [
                'self' => ['href' => self::API_ENDPOINT_URL."/customers/$customerId/orders?limit=10", 'type' => 'application/hal+json'],
                'next' => ['href' => self::API_ENDPOINT_URL."/customers/$customerId/orders?startingAfter=order_123&limit=10", 'type' => 'application/hal+json'],
                'prev' => null,
            ],
        ]);

        $orders = $this->client->customerOrders->pageForCustomerId($customerId, null, null, 10);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_GET,
            self::API_ENDPOINT_URL."/customers/$customerId/orders?limit=10",
            [],
            null
        );
        $this->assertInstanceOf(OrderCollection::class, $orders);
        $this->assertCount(1, $orders);
        $this->assertInstanceOf(Order::class, $orders[0]);
        $this->assertSame('order_123', $orders[0]->id);
        $this->assertTrue($orders->hasNext());
    }

    /** @test */
    public function a_customer_lists_its_own_orders(): void
    {
        $customer = new Customer($this->client);
        $customer->id = 'customer_78b146a7de7d417e9d68d7e6ef193d18';

        $this->httpClient->setSendReturnObjectFromArray([
            'count' => 0,
            'data' => [],
            'links' => ['self' => ['href' => self::API_ENDPOINT_URL.'/customers/'.$customer->id.'/orders', 'type' => 'application/hal+json'], 'next' => null, 'prev' => null],
        ]);

        $this->assertCount(0, $customer->orders());
        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_GET,
            self::API_ENDPOINT_URL."/customers/{$customer->id}/orders?",
            [],
            null
        );
    }
}
