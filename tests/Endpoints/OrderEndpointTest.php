<?php

namespace Vatly\Tests\Endpoints;

use Vatly\API\Exceptions\ApiException;
use Vatly\API\Resources\Order;
use Vatly\API\Resources\OrderCollection;
use Vatly\API\Resources\OrderLine;
use Vatly\API\Types\CancellationReason;
use Vatly\API\Types\Discount;
use Vatly\API\Types\DiscountType;
use Vatly\API\Types\Money;
use Vatly\API\Types\OrderStatus;
use Vatly\API\VatlyApiClient;

class OrderEndpointTest extends BaseEndpointTest
{
    /** @test
     * @throws ApiException
     */
    public function can_get_order(): void
    {
        $orderId = 'order_dummy_id';
        $responseBodyArray = [
            'id' => $orderId,
            'resource' => 'order',
            'customerId' => 'customer_123',
            'testmode' => false,
            'metadata' => [
                'order_id' => '123456',
            ],
            'paymentMethod' => 'ideal',
            'createdAt' => '2023-01-11T10:50:50+02:00',
            'status' => OrderStatus::STATUS_PAID,
            'invoiceNumber' => 'INV 123456',
            'total' => [
                "value" => "96.00",
                "currency" => "EUR",
            ],
            'subtotal' => [
                "value" => "80.00",
                "currency" => "EUR",
            ],
            'reversedSubtotal' => [
                "value" => "20.00",
                "currency" => "EUR",
            ],
            'refundableSubtotal' => [
                "value" => "60.00",
                "currency" => "EUR",
            ],
            'taxSummary' => [
                [
                    'taxRate' => ['name' => 'VAT', 'percentage' => 21, 'taxablePercentage' => 100],
                    'amount' => ['value' => '16.00', 'currency' => 'EUR'],
                ],
            ],
            'lines' => [
                [
                    "id" => "order_item_2a46f4c01d3b47979f4d7b3f58c98be7",
                    "resource" => "orderline",
                    "description" => "PDF Book",
                    "quantity" => 1,
                    "productType" => "subscription",
                    "productId" => "subscription_2a46f4c01d3b47979f4d7b3f58c98be7",
                    "relatedResources" => [
                        "subscriptionId" => "subscription_2a46f4c01d3b47979f4d7b3f58c98be7",
                    ],
                    "basePrice" => [
                        "value" => "80.00",
                        "currency" => "EUR",
                    ],
                    "total" => [
                        "value" => "96.00",
                        "currency" => "EUR",
                    ],
                    "subtotal" => [
                        "value" => "80.00",
                        "currency" => "EUR",
                    ],
                    'taxes' => [
                        [
                            'taxRate' => ['name' => 'VAT', 'percentage' => 21, 'taxablePercentage' => 100],
                            'amount' => ['value' => '16.00', 'currency' => 'EUR'],
                        ],
                    ],
                ],
            ],
            'customerDetails' => [
                'companyName' => 'JOHN DOE INC.',
                'streetAndNumber' => '112 Main Street',
                'streetAdditional' => '3nd floor',
                'postalCode' => '2424 AB',
                'region' => 'New York',
                'fullName' => 'John Doe',
                'city' => 'New York',
                'country' => 'US',
                'taxId' => 'US123456789',
                'email' => 'johndoe@example.com',
            ],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/orders/'.$orderId,
                    'type' => 'application/hal+json',
                ],
                'customer' => [
                    'href' => self::API_ENDPOINT_URL.'/customers/customer_123',
                    'type' => 'application/hal+json',
                ],
                'customerInvoice' => [
                    'href' => self::API_ENDPOINT_URL.'/invoices/invoice_dummy_id',
                    'type' => 'application/pdf',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        /** @var Order $order */
        $order = $this->client->orders->get($orderId, []);

        $this->assertEquals($orderId, $order->id);
        $this->assertEquals('order', $order->resource);
        $this->assertEquals('customer_123', $order->customerId);
        $this->assertFalse($order->testmode);
        $this->assertEquals('ideal', $order->paymentMethod);
        $this->assertEquals(OrderStatus::STATUS_PAID, $order->status);
        $this->assertEquals('96.00', $order->total->value);
        $this->assertEquals('80.00', $order->subtotal->value);
        $this->assertEquals('20.00', $order->reversedSubtotal->value);
        $this->assertEquals('EUR', $order->reversedSubtotal->currency);
        $this->assertEquals('60.00', $order->refundableSubtotal->value);
        $this->assertTrue($order->isReversed());
        $this->assertTrue($order->isPartiallyReversed());
        $this->assertFalse($order->isFullyReversed());
        $this->assertCount(1, $order->taxSummary->items);
        $this->assertEquals('VAT', $order->taxSummary->items[0]->taxRate->name);
        $this->assertEquals(21, $order->taxSummary->items[0]->taxRate->percentage);
        $this->assertEquals(100, $order->taxSummary->items[0]->taxRate->taxablePercentage);
        $this->assertEquals('16.00', $order->taxSummary->items[0]->amount->value);
        $this->assertEquals('EUR', $order->taxSummary->items[0]->amount->currency);
        $this->assertEquals('INV 123456', $order->invoiceNumber);
        $this->assertEquals('2023-01-11T10:50:50+02:00', $order->createdAt);

        $this->assertEquals('https://api.vatly.com/v1/orders/order_dummy_id', $order->links->self->href);
        $this->assertEquals('application/hal+json', $order->links->self->type);
        $this->assertEquals('https://api.vatly.com/v1/customers/customer_123', $order->links->customer->href);
        $this->assertEquals('application/hal+json', $order->links->customer->type);
        $this->assertEquals('https://api.vatly.com/v1/invoices/invoice_dummy_id', $order->links->customerInvoice->href);
        $this->assertEquals('application/pdf', $order->links->customerInvoice->type);


        $this->assertEquals('JOHN DOE INC.', $order->customerDetails->companyName);
        $this->assertEquals('112 Main Street', $order->customerDetails->streetAndNumber);
        $this->assertEquals('3nd floor', $order->customerDetails->streetAdditional);
        $this->assertEquals('2424 AB', $order->customerDetails->postalCode);
        $this->assertEquals('New York', $order->customerDetails->region);
        $this->assertEquals('John Doe', $order->customerDetails->fullName);
        $this->assertEquals('New York', $order->customerDetails->city);
        $this->assertEquals('US', $order->customerDetails->country);
        $this->assertEquals('US123456789', $order->customerDetails->taxId);
        $this->assertEquals('johndoe@example.com', $order->customerDetails->email);

        $this->assertEquals(1, $order->lines()->count());

        /** @var OrderLine $orderLine */
        $orderLine = $order->lines()[0];
        $this->assertEquals('order_item_2a46f4c01d3b47979f4d7b3f58c98be7', $orderLine->id);
        $this->assertEquals('orderline', $orderLine->resource);
        $this->assertEquals('PDF Book', $orderLine->description);
        $this->assertEquals('subscription', $orderLine->productType);
        $this->assertEquals('subscription_2a46f4c01d3b47979f4d7b3f58c98be7', $orderLine->productId);
        $this->assertSame('subscription_2a46f4c01d3b47979f4d7b3f58c98be7', $orderLine->relatedResources->subscriptionId);
        $this->assertEquals("96.00", $orderLine->total->value);
        $this->assertEquals("80.00", $orderLine->subtotal->value);
        $this->assertEquals("80.00", $orderLine->basePrice->value);
        $this->assertCount(1, $orderLine->taxes->items);
        $this->assertEquals("VAT", $orderLine->taxes->items[0]->taxRate->name);
        $this->assertEquals(21, $orderLine->taxes->items[0]->taxRate->percentage);
        $this->assertEquals(100, $orderLine->taxes->items[0]->taxRate->taxablePercentage);
        $this->assertEquals("16.00", $orderLine->taxes->items[0]->amount->value);
        $this->assertEquals("EUR", $orderLine->taxes->items[0]->amount->currency);
    }

    /** @test
     * @throws ApiException
     */
    public function order_line_product_link_defaults_to_null_when_absent(): void
    {
        $orderId = 'order_dummy_id';
        $responseBodyArray = [
            'id' => $orderId,
            'resource' => 'order',
            'testmode' => false,
            'createdAt' => '2023-01-11T10:50:50+02:00',
            'status' => OrderStatus::STATUS_PAID,
            'total' => ['value' => '96.00', 'currency' => 'EUR'],
            'subtotal' => ['value' => '80.00', 'currency' => 'EUR'],
            'reversedSubtotal' => ['value' => '0.00', 'currency' => 'EUR'],
            'refundableSubtotal' => ['value' => '80.00', 'currency' => 'EUR'],
            'taxSummary' => [],
            'lines' => [
                [
                    'id' => 'order_item_2a46f4c01d3b47979f4d7b3f58c98be7',
                    'resource' => 'orderline',
                    'description' => 'PDF Book',
                    'quantity' => 1,
                    'basePrice' => ['value' => '80.00', 'currency' => 'EUR'],
                    'total' => ['value' => '96.00', 'currency' => 'EUR'],
                    'subtotal' => ['value' => '80.00', 'currency' => 'EUR'],
                    'taxes' => [],
                ],
            ],
            'customerDetails' => [],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/orders/'.$orderId,
                    'type' => 'application/hal+json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        /** @var Order $order */
        $order = $this->client->orders->get($orderId, []);

        /** @var OrderLine $orderLine */
        $orderLine = $order->lines()[0];
        $this->assertEquals('order_item_2a46f4c01d3b47979f4d7b3f58c98be7', $orderLine->id);
        $this->assertNull($orderLine->productType);
        $this->assertNull($orderLine->productId);
        $this->assertNull($orderLine->relatedResources);
    }

    /** @test
     * @throws ApiException
     */
    public function order_and_line_discounts_hydrate_as_discounts_with_money(): void
    {
        $orderId = 'order_dummy_id';
        $percentageDiscount = [
            'id' => 'discount_KKYYk6SohKNdSqKyHAzZJ2',
            'description' => 'Black Friday',
            'discountType' => 'percentage',
            'percentage' => '20.00',
            'amount' => ['value' => '20.00', 'currency' => 'USD'],
        ];
        $legacyDiscount = [
            'id' => null,
            'description' => null,
            'discountType' => null,
            'percentage' => null,
            'amount' => ['value' => '1.50', 'currency' => 'USD'],
        ];
        $this->httpClient->setSendReturnObjectFromArray([
            'id' => $orderId,
            'resource' => 'order',
            'status' => OrderStatus::STATUS_PAID,
            'total' => ['value' => '78.65', 'currency' => 'USD'],
            'subtotal' => ['value' => '65.00', 'currency' => 'USD'],
            'taxSummary' => [],
            'discounts' => [$percentageDiscount, $legacyDiscount],
            'lines' => [
                [
                    'id' => 'order_item_discounted',
                    'resource' => 'orderline',
                    'description' => 'Pro plan',
                    'quantity' => 1,
                    'basePrice' => ['value' => '100.00', 'currency' => 'USD'],
                    'total' => ['value' => '78.65', 'currency' => 'USD'],
                    'subtotal' => ['value' => '65.00', 'currency' => 'USD'],
                    'taxes' => [],
                    'discounts' => [$percentageDiscount, $legacyDiscount],
                ],
                [
                    'id' => 'order_item_without_discounts_key',
                    'resource' => 'orderline',
                    'description' => 'Add-on',
                    'quantity' => 1,
                    'basePrice' => ['value' => '0.00', 'currency' => 'USD'],
                    'total' => ['value' => '0.00', 'currency' => 'USD'],
                    'subtotal' => ['value' => '0.00', 'currency' => 'USD'],
                    'taxes' => [],
                ],
            ],
        ]);

        $order = $this->client->orders->get($orderId);

        $this->assertCount(2, $order->discounts);
        $this->assertInstanceOf(Discount::class, $order->discounts[0]);
        $this->assertSame('discount_KKYYk6SohKNdSqKyHAzZJ2', $order->discounts[0]->id);
        $this->assertSame('Black Friday', $order->discounts[0]->description);
        $this->assertSame(DiscountType::PERCENTAGE, $order->discounts[0]->discountType);
        $this->assertSame('20.00', $order->discounts[0]->percentage);
        $this->assertInstanceOf(Money::class, $order->discounts[0]->amount);
        $this->assertSame('USD', $order->discounts[0]->amount->currency);
        $this->assertSame('20.00', $order->discounts[0]->amount->value);

        $this->assertNull($order->discounts[1]->id);
        $this->assertNull($order->discounts[1]->description);
        $this->assertNull($order->discounts[1]->discountType);
        $this->assertNull($order->discounts[1]->percentage);
        $this->assertSame('1.50', $order->discounts[1]->amount->value);

        $lines = $order->lines();
        $this->assertCount(2, $lines[0]->discounts);
        $this->assertInstanceOf(Discount::class, $lines[0]->discounts[0]);
        $this->assertSame('discount_KKYYk6SohKNdSqKyHAzZJ2', $lines[0]->discounts[0]->id);
        $this->assertInstanceOf(Money::class, $lines[0]->discounts[1]->amount);
        $this->assertSame([], $lines[1]->discounts);
    }

    /** @test */
    public function get_orders_list(): void
    {
        $responseBodyArray = [
            'count' => 2,
            'data' => [
                [
                    'id' => 'order_123',
                    'resource' => 'order',
                ],
                [
                    'id' => 'order_456',
                    'resource' => 'order',
                ],
            ],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/orders',
                    'type' => 'application/hal+json',
                ],
                'next' => [
                    'href' => self::API_ENDPOINT_URL.'/orders?startingAfter=order_next_dummy_id',
                    'type' => 'application/hal+json',
                ],
                'prev' => null,
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $orderCollection = $this->client->orders->page();

        $this->assertEquals(2, $orderCollection->count);
        $this->assertCount(2, $orderCollection);
        $this->assertInstanceOf(OrderCollection::class, $orderCollection);
        $this->assertInstanceOf(Order::class, $orderCollection[0]);
        $this->assertInstanceOf(Order::class, $orderCollection[1]);
        $this->assertEquals('order', $orderCollection[0]->resource);
        $this->assertEquals('order', $orderCollection[1]->resource);
        $this->assertEquals('order_123', $orderCollection[0]->id);
        $this->assertEquals('order_456', $orderCollection[1]->id);

        $this->assertEquals(self::API_ENDPOINT_URL.'/orders', $orderCollection->links->self->href);
        $this->assertEquals('application/hal+json', $orderCollection->links->self->type);
        $this->assertEquals(self::API_ENDPOINT_URL.'/orders?startingAfter=order_next_dummy_id', $orderCollection->links->next->href);
        $this->assertEquals('application/hal+json', $orderCollection->links->next->type);
        $this->assertNull($orderCollection->links->prev);

        $this->assertNull($orderCollection->previous());
    }

    /** @test */
    public function can_get_previous_page(): void
    {
        $responseBodyArray = [
            [
                'count' => 1,
                'data' => [
                    ['id' => 'order_123', 'resource' => 'order',],
                ],
                'links' => [
                    'self' => [
                        'href' => self::API_ENDPOINT_URL.'/orders?startingAfter=order_next_dummy_id',
                        'type' => 'application/hal+json',
                    ],
                    'next' => null,
                    'prev' => [
                        'href' => self::API_ENDPOINT_URL.'/orders?endingBefore=order_previous_dummy_id',
                        'type' => 'application/hal+json',
                    ],
                ],
            ],
            [
                'count' => 1,
                'data' => [
                    ['id' => 'order_456', 'resource' => 'order',],
                ],
                'links' => [
                    'self' => [
                        'href' => self::API_ENDPOINT_URL.'/orders?startingAfter=order_previous_dummy_id',
                        'type' => 'application/hal+json',
                    ],
                    'next' => [
                        'href' => self::API_ENDPOINT_URL.'/orders?startingAfter=order_next_dummy_id',
                        'type' => 'application/hal+json',
                    ],
                    'prev' => [
                        'href' => self::API_ENDPOINT_URL.'/orders',
                        'type' => 'application/hal+json',
                    ],
                ],
            ],
        ];

        $this->httpClient->setSendReturnCollectionFromArray($responseBodyArray);

        $orderCollection = $this->client->orders->page();

        $previousOrderCollection = $orderCollection->previous();

        $this->assertEquals(1, $previousOrderCollection->count);
        $this->assertCount(1, $previousOrderCollection);
        $this->assertInstanceOf(OrderCollection::class, $previousOrderCollection);

        $order = $previousOrderCollection[0];
        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals('order', $order->resource);
        $this->assertEquals('order_456', $order->id);
    }

    /** @test */
    public function can_request_address_update_link(): void
    {
        $orderId = 'order_dummy_id';
        $responseBodyArray = [
            'href' => self::API_ENDPOINT_URL."/customer/invoices/$orderId?editable=true&signature=1234567890abcdef",
            'type' => 'text/html',
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $response = $this->client->orders->requestAddressUpdateLink($orderId);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL.'/orders/'.$orderId.'/invoice-update-link',
            [],
            null
        );
        $this->assertEquals(self::API_ENDPOINT_URL."/customer/invoices/$orderId?editable=true&signature=1234567890abcdef", $response->href);
    }

    /** @test */
    public function it_hydrates_cancellation_reason(): void
    {
        $data = $this->canceledOrderDemoData();
        $data['cancellationReason'] = 'payment_failure';

        $this->httpClient->setSendReturnObjectFromArray($data);

        /** @var Order $order */
        $order = $this->client->orders->get($data['id']);

        $this->assertTrue($order->isCanceled());
        $this->assertSame(CancellationReason::PAYMENT_FAILURE, $order->cancellationReason);
    }

    /** @test */
    public function it_exposes_null_cancellation_reason_when_the_api_returns_null(): void
    {
        $data = $this->canceledOrderDemoData();
        $data['cancellationReason'] = null;

        $this->httpClient->setSendReturnObjectFromArray($data);

        /** @var Order $order */
        $order = $this->client->orders->get($data['id']);

        $this->assertNull($order->cancellationReason);
    }

    /** @test */
    public function cancellation_reason_defaults_to_null_when_absent(): void
    {
        $data = $this->canceledOrderDemoData();

        $this->httpClient->setSendReturnObjectFromArray($data);

        /** @var Order $order */
        $order = $this->client->orders->get($data['id']);

        $this->assertNull($order->cancellationReason);
    }

    /** @test */
    public function reversal_predicates_reflect_the_reversed_subtotal(): void
    {
        // Not reversed.
        $order = $this->orderWith('100.00', '0.00');
        $this->assertFalse($order->isReversed());
        $this->assertFalse($order->isPartiallyReversed());
        $this->assertFalse($order->isFullyReversed());

        // Partially reversed.
        $order = $this->orderWith('100.00', '40.00');
        $this->assertTrue($order->isReversed());
        $this->assertTrue($order->isPartiallyReversed());
        $this->assertFalse($order->isFullyReversed());

        // Fully reversed.
        $order = $this->orderWith('100.00', '100.00');
        $this->assertTrue($order->isReversed());
        $this->assertFalse($order->isPartiallyReversed());
        $this->assertTrue($order->isFullyReversed());

        // Overshoot still counts as fully reversed (>=).
        $order = $this->orderWith('100.00', '100.01');
        $this->assertTrue($order->isFullyReversed());
        $this->assertFalse($order->isPartiallyReversed());
    }

    /** @test */
    public function reversal_predicates_reject_mismatched_currencies(): void
    {
        $order = new Order($this->client);
        $order->subtotal = new Money('EUR', '100.00');
        $order->reversedSubtotal = new Money('USD', '50.00');

        $this->expectException(\Vatly\API\Exceptions\InvalidArgumentException::class);

        $order->isFullyReversed();
    }

    private function canceledOrderDemoData(): array
    {
        return [
            'id' => 'order_66fc8a40718b46bea50f1a25f456d243',
            'resource' => 'order',
            'testmode' => false,
            'createdAt' => '2023-01-11T10:50:50+02:00',
            'status' => OrderStatus::STATUS_CANCELED,
            'total' => ['value' => '96.00', 'currency' => 'EUR'],
            'subtotal' => ['value' => '80.00', 'currency' => 'EUR'],
            'reversedSubtotal' => ['value' => '0.00', 'currency' => 'EUR'],
            'refundableSubtotal' => ['value' => '0.00', 'currency' => 'EUR'],
            'taxSummary' => [],
            'lines' => [],
            'customerDetails' => [],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/orders/order_66fc8a40718b46bea50f1a25f456d243',
                    'type' => 'application/hal+json',
                ],
            ],
        ];
    }

    private function orderWith(string $subtotal, string $reversedSubtotal): Order
    {
        $order = new Order($this->client);
        $order->subtotal = new Money('EUR', $subtotal);
        $order->reversedSubtotal = new Money('EUR', $reversedSubtotal);

        return $order;
    }
}
