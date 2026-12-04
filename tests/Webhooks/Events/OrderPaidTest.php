<?php

declare(strict_types=1);

namespace Vatly\Tests\Webhooks\Events;

use Vatly\API\Resources\Order;
use Vatly\API\Types\Money;
use Vatly\API\Types\OrderLineData;
use Vatly\API\Types\OrderLineRelatedResources;
use Vatly\API\Types\TaxSummaryCollection;
use Vatly\API\Types\WebhookEventName;
use Vatly\API\Webhooks\Events\OrderPaid;
use Vatly\Tests\BaseTestCase;

class OrderPaidTest extends BaseTestCase
{
    private function makeApiOrder(): Order
    {
        $order = new Order($this->client);
        $order->id = 'ord_123';
        $order->customerId = 'cus_456';
        $order->status = 'paid';
        $order->total = new Money('USD', '49.99');
        $order->subtotal = new Money('USD', '41.31');
        $order->invoiceNumber = 'INV-2024-002';
        $order->paymentMethod = 'ideal';
        $order->testmode = true;
        $order->metadata = null;
        $order->taxSummary = new TaxSummaryCollection([
            [
                'taxRate' => ['name' => 'VAT', 'percentage' => 21.0, 'taxablePercentage' => 100.0],
                'amount' => ['currency' => 'USD', 'value' => '8.68'],
            ],
        ]);
        $order->lines = [];

        return $order;
    }

    /**
     * Build a raw API-shaped order line (the wire shape `Order::lines()`
     * hydrates), not a pre-built resource.
     *
     * @return object
     */
    private function makeApiLine(
        string $id,
        string $description,
        int $quantity,
        string $basePrice,
        string $total,
        string $subtotal,
        ?string $productType,
        ?string $productId,
    ): object {
        return (object) json_decode((string) json_encode([
            'id' => $id,
            'resource' => 'orderline',
            'description' => $description,
            'quantity' => $quantity,
            'productType' => $productType,
            'productId' => $productId,
            'basePrice' => ['currency' => 'EUR', 'value' => $basePrice],
            'total' => ['currency' => 'EUR', 'value' => $total],
            'subtotal' => ['currency' => 'EUR', 'value' => $subtotal],
            'taxes' => [
                [
                    'taxRate' => ['name' => 'VAT', 'percentage' => 21.0, 'taxablePercentage' => 100.0],
                    'amount' => ['currency' => 'EUR', 'value' => '4.20'],
                ],
            ],
        ]));
    }

    public function test_it_has_correct_vatly_event_name_constant(): void
    {
        $this->assertSame('order.paid', OrderPaid::VATLY_EVENT_NAME);
        $this->assertSame(WebhookEventName::ORDER_PAID, OrderPaid::VATLY_EVENT_NAME);
    }

    public function test_it_builds_from_api_order_resource_with_tax_breakdown(): void
    {
        $event = OrderPaid::fromApiOrder($this->makeApiOrder());

        $this->assertSame('cus_456', $event->customerId);
        $this->assertSame('ord_123', $event->orderId);
        $this->assertSame('paid', $event->status);
        $this->assertInstanceOf(Money::class, $event->total);
        $this->assertSame('49.99', $event->total->value);
        $this->assertSame(4999, $event->total->toCents());
        $this->assertSame('USD', $event->total->currency);
        $this->assertInstanceOf(Money::class, $event->subtotal);
        $this->assertSame('41.31', $event->subtotal->value);
        $this->assertSame(4131, $event->subtotal->toCents());
        $this->assertSame('INV-2024-002', $event->invoiceNumber);
        $this->assertSame('ideal', $event->paymentMethod);
        $this->assertTrue($event->testmode);
        $this->assertInstanceOf(TaxSummaryCollection::class, $event->taxSummary);
        $this->assertCount(1, $event->taxSummary->items);
        $this->assertSame('VAT', $event->taxSummary->items[0]->taxRate->name);
        $this->assertSame('8.68', $event->taxSummary->items[0]->amount->value);
    }

    public function test_it_passes_through_the_api_tax_summary_collection(): void
    {
        $order = $this->makeApiOrder();

        $event = OrderPaid::fromApiOrder($order);

        $this->assertSame($order->taxSummary, $event->taxSummary);
    }

    public function test_it_builds_from_api_order_with_no_customer_or_invoice(): void
    {
        $order = $this->makeApiOrder();
        $order->customerId = null;
        $order->invoiceNumber = null;
        $order->paymentMethod = null;
        $order->total = new Money('GBP', '15.00');
        $order->subtotal = new Money('GBP', '12.40');
        $order->taxSummary = new TaxSummaryCollection([]);

        $event = OrderPaid::fromApiOrder($order);

        $this->assertSame('', $event->customerId);
        $this->assertNull($event->invoiceNumber);
        $this->assertNull($event->paymentMethod);
        $this->assertSame('15.00', $event->total->value);
        $this->assertSame(1500, $event->total->toCents());
        $this->assertSame('GBP', $event->total->currency);
        $this->assertSame('12.40', $event->subtotal->value);
        $this->assertSame(1240, $event->subtotal->toCents());
        $this->assertCount(0, $event->taxSummary->items);
        $this->assertNull($event->metadata);
    }

    public function test_it_carries_metadata_from_api_order_array(): void
    {
        $order = $this->makeApiOrder();
        $order->metadata = ['vatly_transaction_id' => 'tx_42', 'source' => 'checkout'];

        $event = OrderPaid::fromApiOrder($order);

        $this->assertSame(
            ['vatly_transaction_id' => 'tx_42', 'source' => 'checkout'],
            $event->metadata,
        );
    }

    public function test_it_normalizes_object_metadata_from_api_order(): void
    {
        $order = \Vatly\API\Resources\ResourceFactory::createResourceFromApiResult(
            (object) ['metadata' => json_decode('{"vatly_transaction_id":"tx_42"}')],
            $this->makeApiOrder(),
        );

        $event = OrderPaid::fromApiOrder($order);

        $this->assertSame(['vatly_transaction_id' => 'tx_42'], $order->metadata);
        $this->assertSame(['vatly_transaction_id' => 'tx_42'], $event->metadata);
    }

    public function test_it_maps_api_order_lines_with_product_fields_and_money(): void
    {
        $order = $this->makeApiOrder();
        $order->lines = [
            $this->makeApiLine('order_item_sub', 'Pro plan — monthly', 1, '20.00', '24.20', '20.00', 'subscription', 'subscription_abc'),
            $this->makeApiLine('order_item_addon', 'Seat add-on', 3, '5.00', '18.15', '15.00', 'one_off_product', 'product_seat'),
        ];

        $event = OrderPaid::fromApiOrder($order);

        $this->assertCount(2, $event->lines);
        $this->assertContainsOnlyInstancesOf(OrderLineData::class, $event->lines);

        $sub = $event->lines[0];
        $this->assertSame('order_item_sub', $sub->vatlyId);
        $this->assertSame('Pro plan — monthly', $sub->description);
        $this->assertSame(1, $sub->quantity);
        $this->assertInstanceOf(Money::class, $sub->basePrice);
        $this->assertSame(2000, $sub->basePrice->toCents());
        $this->assertSame('EUR', $sub->total->currency);
        $this->assertSame(2420, $sub->total->toCents());
        $this->assertSame(2000, $sub->subtotal->toCents());
        $this->assertSame('subscription', $sub->productType);
        $this->assertSame('subscription_abc', $sub->productId);
        $this->assertInstanceOf(TaxSummaryCollection::class, $sub->taxSummary);
        $this->assertCount(1, $sub->taxSummary->items);
        $this->assertSame('VAT', $sub->taxSummary->items[0]->taxRate->name);

        $addon = $event->lines[1];
        $this->assertSame('order_item_addon', $addon->vatlyId);
        $this->assertSame(3, $addon->quantity);
        $this->assertSame(500, $addon->basePrice->toCents());
        $this->assertSame(1815, $addon->total->toCents());
        $this->assertSame(1500, $addon->subtotal->toCents());
        $this->assertSame('one_off_product', $addon->productType);
        $this->assertSame('product_seat', $addon->productId);
    }

    public function test_it_maps_a_line_with_null_product_attribution(): void
    {
        $order = $this->makeApiOrder();
        $order->lines = [
            $this->makeApiLine('order_item_unattributed', 'Legacy line', 1, '10.00', '10.00', '10.00', null, null),
        ];

        $event = OrderPaid::fromApiOrder($order);

        $this->assertCount(1, $event->lines);
        $this->assertNull($event->lines[0]->productType);
        $this->assertNull($event->lines[0]->productId);
    }

    public function test_it_maps_related_resources_and_keeps_null_and_unresolved_apart(): void
    {
        $signup = $this->makeApiLine('order_item_signup', 'Pro plan — initial checkout', 1, '20.00', '24.20', '20.00', 'subscription_plan', 'subscription_plan_pro');
        $signup->relatedResources = json_decode('{"subscriptionId":"subscription_abc"}');

        $unresolvedSignup = $this->makeApiLine('order_item_pending', 'Pro plan — initial checkout', 1, '20.00', '24.20', '20.00', 'subscription_plan', 'subscription_plan_pro');
        $unresolvedSignup->relatedResources = json_decode('{"subscriptionId":null}');

        $oneOff = $this->makeApiLine('order_item_book', 'PDF Book', 1, '10.00', '12.10', '10.00', 'one_off_product', 'product_book');
        $oneOff->relatedResources = null;

        $legacy = $this->makeApiLine('order_item_legacy', 'Legacy line', 1, '10.00', '10.00', '10.00', 'subscription', 'subscription_abc');

        $order = $this->makeApiOrder();
        $order->lines = [$signup, $unresolvedSignup, $oneOff, $legacy];

        $event = OrderPaid::fromApiOrder($order);

        $this->assertInstanceOf(OrderLineRelatedResources::class, $event->lines[0]->relatedResources);
        $this->assertSame('subscription_abc', $event->lines[0]->relatedResources->subscriptionId);
        $this->assertSame('subscription_plan', $event->lines[0]->productType);
        $this->assertSame('subscription_plan_pro', $event->lines[0]->productId);

        $this->assertInstanceOf(OrderLineRelatedResources::class, $event->lines[1]->relatedResources);
        $this->assertNull($event->lines[1]->relatedResources->subscriptionId);

        $this->assertNull($event->lines[2]->relatedResources);
        $this->assertNull($event->lines[3]->relatedResources);
    }

    public function test_it_defaults_to_empty_lines(): void
    {
        $event = OrderPaid::fromApiOrder($this->makeApiOrder());

        $this->assertSame([], $event->lines);
    }
}
