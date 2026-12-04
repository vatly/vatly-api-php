<?php

declare(strict_types=1);

namespace Vatly\Tests\API\Resources;

use Vatly\API\Resources\Order;
use Vatly\API\Resources\ResourceFactory;
use Vatly\API\Types\Link;
use Vatly\Tests\BaseTestCase;

class RawPayloadTest extends BaseTestCase
{
    public function test_fields_the_sdk_does_not_declare_are_only_in_the_raw_payload(): void
    {
        $payload = [
            'id' => 'order_1',
            'futureField' => ['nested' => ['value' => 1]],
            'total' => ['value' => '10.00', 'currency' => 'EUR'],
            'links' => [
                'self' => ['href' => 'https://api.vatly.com/v1/orders/order_1', 'type' => 'application/hal+json'],
                'futureLink' => ['href' => 'https://api.vatly.com/v1/future', 'type' => 'application/json'],
                'customer' => ['unexpected' => 'shape'],
            ],
        ];

        $order = ResourceFactory::createResourceFromApiResult(
            json_decode((string) json_encode($payload)),
            new Order($this->client),
        );

        $this->assertSame($payload, $order->getRawPayload());
        $this->assertArrayNotHasKey('futureField', get_object_vars($order));
        $this->assertArrayNotHasKey('futureLink', get_object_vars($order->links));
        $this->assertSame('10.00', $order->total->value);
        $this->assertInstanceOf(Link::class, $order->links->self);
        $this->assertNull($order->links->customer);
    }

    public function test_lines_keep_their_own_raw_payload(): void
    {
        $line = [
            'id' => 'order_item_1',
            'description' => 'Pro plan',
            'futureLineField' => 'x',
        ];

        $order = ResourceFactory::createResourceFromApiResult(
            json_decode((string) json_encode(['id' => 'order_1', 'lines' => [$line]])),
            new Order($this->client),
        );

        $this->assertSame($line, $order->lines()[0]->getRawPayload());
    }

    public function test_the_raw_payload_keeps_whole_valued_floats_as_floats(): void
    {
        $body = '{"id":"order_1","futureTax":[{"rate":{"percentage":21.0}}],"futureRatio":100.0,"count":3}';

        $order = ResourceFactory::createResourceFromApiResult(json_decode($body), new Order($this->client));

        $this->assertSame(json_decode($body, true), $order->getRawPayload());
    }

    public function test_a_resource_not_built_from_a_response_has_an_empty_raw_payload(): void
    {
        $this->assertSame([], (new Order($this->client))->getRawPayload());
    }
}
