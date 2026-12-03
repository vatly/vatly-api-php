<?php

declare(strict_types=1);

namespace Vatly\Tests\API\Resources;

use Vatly\API\Resources\Order;
use Vatly\API\Resources\ResourceFactory;
use Vatly\API\Types\Link;
use Vatly\Tests\BaseTestCase;

class UnknownLinksTest extends BaseTestCase
{
    public function test_links_in_shapes_the_sdk_does_not_know_are_kept_instead_of_rejected(): void
    {
        $order = ResourceFactory::createResourceFromApiResult(json_decode((string) json_encode([
            'id' => 'order_1',
            'links' => [
                'self' => ['href' => 'https://api.vatly.com/v1/orders/order_1', 'type' => 'application/hal+json'],
                'futureLinkWithoutType' => ['href' => 'https://api.vatly.com/v1/future'],
                'futureLinkList' => [['href' => 'https://api.vatly.com/v1/a', 'type' => 'text/html']],
                'customer' => null,
            ],
        ])), new Order($this->client));

        $this->assertInstanceOf(Link::class, $order->links->self);
        $this->assertSame('application/hal+json', $order->links->self->type);
        $links = get_object_vars($order->links);
        $this->assertInstanceOf(Link::class, $links['futureLinkWithoutType']);
        $this->assertSame('https://api.vatly.com/v1/future', $links['futureLinkWithoutType']->href);
        $this->assertSame('', $links['futureLinkWithoutType']->type);
        $this->assertIsArray($links['futureLinkList']);
        $this->assertNull($order->links->customer);
    }
}
