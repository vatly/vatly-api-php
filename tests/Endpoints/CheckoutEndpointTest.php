<?php

declare(strict_types=1);

namespace Vatly\Tests\Endpoints;

use Vatly\API\Resources\Checkout;
use Vatly\API\Resources\CheckoutCollection;
use Vatly\API\Resources\Links\PaginationLinks;
use Vatly\API\Types\CheckoutStatus;
use Vatly\API\Types\Link;
use Vatly\API\VatlyApiClient;

class CheckoutEndpointTest extends BaseEndpointTest
{
    /** @test */
    public function can_create_checkout()
    {
        $responseBodyArray = [
            'id' => "checkout_dummy_id",
            'resource' => 'checkout',
            'testmode' => true,
            'redirectUrlSuccess' => 'https://www.sandorian.com/success',
            'redirectUrlCanceled' => 'https://www.sandorian.com/canceled',
            'status' => CheckoutStatus::STATUS_CREATED,
            'createdAt' => '2023-01-11T10:50:50+02:00',
            'expiresAt' => '2023-01-12T10:50:50+02:00',
            'metadata' => [
                'order_id' => '123456',
            ],
            'links' => [
                'checkoutUrl' => [
                    'href' => self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id',
                    'type' => 'text/html',
                ],
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id',
                    'type' => 'application/json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $checkout = $this->client->checkouts->create([
            'profileId' => 'profile_123', // TODO check if this is required at this moment
            'products' => [ // list of one-off-product IDs and subscription plan IDs
                [
                    'id' => 'one_off_product_abc_987',
                ],
                [
                    'id' => 'one_off_product_xyz_123',
                    // optional product overrides would go here, i.e. price, quantity
                ],
            ],
            'redirectUrlSuccess' => 'https://www.sandorian.com/success',
            'redirectUrlCanceled' => 'https://www.sandorian.com/canceled',
            'testmode' => true,
            'metadata' => ['order_id' => '123456'], // optional
            'webhookUrls' => [
                'paid' => 'https://your-website.com/webhooks/vatly/order/123/paid',
                'canceled' => 'https://your-website.com/webhooks/vatly/order/123/canceled',
                'refundCompleted' => 'https://your-website.com/webhooks/vatly/order/123/refund-completed',
                'refundCanceled' => 'https://your-website.com/webhooks/vatly/order/123/refund-canceled',
                'refundFailed' => 'https://your-website.com/webhooks/vatly/order/123/refund-failed',
            ],
        ], [
            //
        ]);

        $this->assertInstanceOf(Checkout::class, $checkout);
        $this->assertEquals("checkout_dummy_id", $checkout->id);
        $this->assertEquals("checkout", $checkout->resource);
        $this->assertEquals(CheckoutStatus::STATUS_CREATED, $checkout->status);
        $this->assertEquals("https://www.sandorian.com/success", $checkout->redirectUrlSuccess);
        $this->assertEquals("https://www.sandorian.com/canceled", $checkout->redirectUrlCanceled);
        $this->assertTrue($checkout->testmode);
        $this->assertEquals(self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id', $checkout->links->checkoutUrl->href);
        $this->assertEquals(self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id', $checkout->links->self->href);
        $this->assertEquals('2023-01-12T10:50:50+02:00', $checkout->expiresAt);
        $this->assertEquals($responseBodyArray['metadata'], (array) $checkout->metadata);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL."/checkouts",
            [],
            '{
                        "profileId":"profile_123",
                        "products": [
                            {
                                "id": "one_off_product_abc_987"
                            },
                            {
                                "id": "one_off_product_xyz_123"
                            }
                        ],
                        "redirectUrlSuccess":"https://www.sandorian.com/success",
                        "redirectUrlCanceled":"https://www.sandorian.com/canceled",
                        "testmode":true,
                        "metadata": {
                            "order_id": "123456"
                        },
                        "webhookUrls": {
                            "paid": "https://your-website.com/webhooks/vatly/order/123/paid",
                            "canceled": "https://your-website.com/webhooks/vatly/order/123/canceled",
                            "refundCompleted": "https://your-website.com/webhooks/vatly/order/123/refund-completed",
                            "refundCanceled": "https://your-website.com/webhooks/vatly/order/123/refund-canceled",
                            "refundFailed": "https://your-website.com/webhooks/vatly/order/123/refund-failed"
                        }
                    }'
        );
    }

    /**
     * Replays the PHP example from the "Discounts" section of
     * docs.vatly.com/api-reference/checkouts: `discounts` is a plain array and
     * reaches the API unchanged, number types included.
     *
     * @test
     */
    public function create_checkout_sends_discounts_unchanged(): void
    {
        $this->httpClient->setSendReturnObjectFromArray([
            'id' => 'checkout_dummy_id',
            'resource' => 'checkout',
            'status' => CheckoutStatus::STATUS_CREATED,
        ]);

        $this->client->checkouts->create([
            'products' => [
                ['id' => 'subscription_plan_Rk5pQrSvWm8NjLhYbUcP'],
            ],
            'discounts' => [
                ['description' => 'Black Friday', 'percentage' => 20],
            ],
            'redirectUrlSuccess' => 'https://example.com/success',
            'redirectUrlCanceled' => 'https://example.com/canceled',
        ]);
        $this->client->checkouts->create([
            'products' => [
                ['id' => 'subscription_plan_Rk5pQrSvWm8NjLhYbUcP'],
            ],
            'discounts' => [
                ['description' => 'Welcome', 'amount' => ['value' => '10.00', 'currency' => 'EUR']],
            ],
        ]);

        $sends = $this->httpClient->recordedSends();
        $this->assertCount(2, $sends);
        $this->assertSame(
            '{"products":[{"id":"subscription_plan_Rk5pQrSvWm8NjLhYbUcP"}],'
            .'"discounts":[{"description":"Black Friday","percentage":20}],'
            .'"redirectUrlSuccess":"https:\/\/example.com\/success",'
            .'"redirectUrlCanceled":"https:\/\/example.com\/canceled"}',
            $sends[0]['httpBody'],
        );
        $this->assertSame(
            '{"products":[{"id":"subscription_plan_Rk5pQrSvWm8NjLhYbUcP"}],'
            .'"discounts":[{"description":"Welcome","amount":{"value":"10.00","currency":"EUR"}}]}',
            $sends[1]['httpBody'],
        );
    }

    /** @test */
    public function can_create_checkout_with_idempotency_key()
    {
        $responseBodyArray = [
            'id' => "checkout_dummy_id",
            'resource' => 'checkout',
            'status' => \Vatly\API\Types\CheckoutStatus::STATUS_CREATED,
            'links' => [
                'checkoutUrl' => [
                    'href' => self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id',
                    'type' => 'text/html',
                ],
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id',
                    'type' => 'application/json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $checkout = $this->client->checkouts->create([
            'profileId' => 'profile_123',
        ], [
            'idempotencyKey' => 'my-custom-idempotency-key',
        ]);

        $this->assertInstanceOf(Checkout::class, $checkout);

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertEquals('my-custom-idempotency-key', $headers['Idempotency-Key']);
    }

    /** @test */
    public function can_get_checkout()
    {
        $responseBodyArray = [
            'id' => "checkout_dummy_id",
            'resource' => 'checkout',
            'customerId' => 'customer_123',
            'orderId' => 'order_123',
            'testmode' => true,
            'redirectUrlSuccess' => 'https://www.sandorian.com/success',
            'redirectUrlCanceled' => 'https://www.sandorian.com/canceled',
            'metadata' => [
                'order_id' => '123456',
            ],
            'status' => CheckoutStatus::STATUS_PAID,
            'links' => [
                'checkoutUrl' => [
                    'href' => self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id',
                    'type' => 'text/html',
                ],
                'self' => [
                   'href' => self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id',
                   'type' => 'application/hal+json',
                ],
                'order' => [
                    'href' => self::API_ENDPOINT_URL.'/orders/order_123',
                    'type' => 'application/hal+json',
                ],
            ],
        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $checkout = $this->client->checkouts->get('checkout_dummy_id', []);

        $this->assertInstanceOf(Checkout::class, $checkout);
        $this->assertEquals("checkout_dummy_id", $checkout->id);
        $this->assertEquals("customer_123", $checkout->customerId);
        $this->assertEquals("order_123", $checkout->orderId);
        $this->assertEquals("checkout", $checkout->resource);
        $this->assertEquals(CheckoutStatus::STATUS_PAID, $checkout->status);
        $this->assertEquals("https://www.sandorian.com/success", $checkout->redirectUrlSuccess);
        $this->assertEquals("https://www.sandorian.com/canceled", $checkout->redirectUrlCanceled);
        $this->assertTrue($checkout->testmode);
        $this->assertEquals(self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id', $checkout->links->checkoutUrl->href);
        $this->assertEquals(self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id', $checkout->links->self->href);
        $this->assertEquals(self::API_ENDPOINT_URL.'/orders/order_123', $checkout->links->order->href);
        $this->assertEquals($responseBodyArray['metadata'],  (array) $checkout->metadata);
    }

    /** @test */
    public function can_get_checkouts_list()
    {
        $responseBodyArray = [
            'count' => 1,
            'data' => [
                [
                    'id' => "checkout_dummy_id",
                    'resource' => 'checkout',
                            'orderId' => 'order_123',
                    'testmode' => true,
                    'redirectUrlSuccess' => 'https://www.sandorian.com/success',
                    'redirectUrlCanceled' => 'https://www.sandorian.com/canceled',
                    'status' => CheckoutStatus::STATUS_CREATED,
                    'links' => [
                        'checkoutUrl' => [
                            'href' => self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id',
                            'type' => 'text/html',
                        ],
                        'self' => [
                            'href' => self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id',
                            'type' => 'application/hal+json',
                        ],
                    ],
                ],
            ],
            'links' => [
                'self' => [
                    'href' => self::API_ENDPOINT_URL.'/checkouts',
                    'type' => 'application/hal+json',
                ],
                'next' => [
                    'href' => self::API_ENDPOINT_URL.'/checkouts?startingAfter=checkout_next_dummy_id',
                    'type' => 'application/hal+json',
                ],
                'prev' => null,
            ],

        ];

        $this->httpClient->setSendReturnObjectFromArray($responseBodyArray);

        $checkoutCollection = $this->client->checkouts->page();

        $this->assertInstanceOf(CheckoutCollection::class, $checkoutCollection);
        $this->assertNull($checkoutCollection->links->prev);
        $this->assertEquals(self::API_ENDPOINT_URL.'/checkouts?startingAfter=checkout_next_dummy_id', $checkoutCollection->links->next->href);
        $this->assertEquals(1, $checkoutCollection->count);

        $checkout = $checkoutCollection[0];
        $this->assertInstanceOf(Checkout::class, $checkout);
        $this->assertEquals("checkout_dummy_id", $checkout->id);
        $this->assertEquals("order_123", $checkout->orderId);
        $this->assertEquals("checkout", $checkout->resource);
        $this->assertEquals(CheckoutStatus::STATUS_CREATED, $checkout->status);
        $this->assertEquals("https://www.sandorian.com/success", $checkout->redirectUrlSuccess);
        $this->assertEquals("https://www.sandorian.com/canceled", $checkout->redirectUrlCanceled);
        $this->assertTrue($checkout->testmode);
        $this->assertEquals(self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id', $checkout->links->checkoutUrl->href);
        $this->assertEquals(self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id', $checkout->links->self->href);
    }

    /** @test */
    public function cat_get_to_next_page(): void
    {
        $responseBodyArrayCollection = [
            [
                'count' => 1,
                'data' => [
                    ['id' => "checkout_dummy_id", 'resource' => 'checkout'],
                ],
                'links' => [
                    'self' => [
                        'href' => self::API_ENDPOINT_URL.'/checkouts',
                        'type' => 'application/hal+json',
                    ],
                    'next' => [
                        'href' => self::API_ENDPOINT_URL.'/checkouts?startingAfter=checkout_next_dummy_id',
                        'type' => 'application/hal+json',
                    ],
                    'prev' => null,
                ],

            ],
            [
                'count' => 1,
                'data' => [
                    [
                        'id' => "checkout_next_dummy_id",
                        'resource' => 'checkout',
                        'orderId' => 'order_123',
                        'testmode' => true,
                    ],
                ],
                'links' => [
                    'self' => [
                        'href' => self::API_ENDPOINT_URL.'/checkouts?startingAfter=checkout_next_dummy_id',
                        'type' => 'application/hal+json',
                    ],
                    'next' => null,
                    'prev' => [
                        'href' => self::API_ENDPOINT_URL.'/checkouts',
                        'type' => 'application/hal+json',
                    ],
                ],

            ],
        ];

        $this->httpClient->setSendReturnCollectionFromArray($responseBodyArrayCollection);

        $checkoutCollection = $this->client->checkouts->page();

        /** @var CheckoutCollection $nextCheckoutCollection */
        $nextCheckoutCollection = $checkoutCollection->next();

        $this->assertWasSent(
            VatlyApiClient::HTTP_GET,
            self::API_ENDPOINT_URL.'/checkouts?startingAfter=checkout_next_dummy_id',
            [],
            null
        );

        $checkout = $nextCheckoutCollection[0];

        $this->assertInstanceOf(CheckoutCollection::class, $nextCheckoutCollection);
        $this->assertInstanceOf(PaginationLinks::class, $nextCheckoutCollection->links);
        $this->assertInstanceOf(Link::class, $nextCheckoutCollection->links->prev);
        $this->assertEquals(self::API_ENDPOINT_URL.'/checkouts', $nextCheckoutCollection->links->prev->href);
        $this->assertNull($nextCheckoutCollection->links->next);
        $this->assertEquals(1, $nextCheckoutCollection->count);

        $this->assertInstanceOf(Checkout::class, $checkout);
        $this->assertEquals("checkout_next_dummy_id", $checkout->id);
        $this->assertEquals("checkout", $checkout->resource);
        $this->assertEquals("order_123", $checkout->orderId);
        $this->assertTrue($checkout->testmode);
    }

    /** @test */
    public function can_create_checkout_with_a_locale()
    {
        $this->httpClient->setSendReturnObjectFromArray([
            'id' => 'checkout_dummy_id',
            'resource' => 'checkout',
            'testmode' => true,
            'redirectUrlSuccess' => 'https://www.sandorian.com/success',
            'redirectUrlCanceled' => 'https://www.sandorian.com/canceled',
            'locale' => 'de',
            'status' => CheckoutStatus::STATUS_CREATED,
            'metadata' => null,
            'links' => [
                'checkoutUrl' => ['href' => self::WEBSITE_ENDPOINT_URL.'/checkout/checkout_dummy_id', 'type' => 'text/html'],
                'self' => ['href' => self::API_ENDPOINT_URL.'/checkouts/checkout_dummy_id', 'type' => 'application/json'],
            ],
        ]);

        /** @var Checkout $checkout */
        $checkout = $this->client->checkouts->create([
            'products' => [['id' => 'one_off_product_abc_987']],
            'redirectUrlSuccess' => 'https://www.sandorian.com/success',
            'redirectUrlCanceled' => 'https://www.sandorian.com/canceled',
            'locale' => 'de',
        ]);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL.'/checkouts',
            [],
            '{"products":[{"id":"one_off_product_abc_987"}],"redirectUrlSuccess":"https://www.sandorian.com/success","redirectUrlCanceled":"https://www.sandorian.com/canceled","locale":"de"}'
        );

        $this->assertInstanceOf(Checkout::class, $checkout);
        $this->assertEquals('de', $checkout->locale);
    }

    /**
     * @test
     * @dataProvider trialDaysBelowOneProvider
     */
    public function it_refuses_trial_days_below_one_without_sending($trialDays): void
    {
        try {
            $this->client->checkouts->create([
                'products' => [
                    ['id' => 'subscription_plan_ok', 'trialDays' => 14],
                    ['id' => 'subscription_plan_abc', 'trialDays' => $trialDays],
                ],
                'redirectUrlSuccess' => 'https://example.com/success',
                'redirectUrlCanceled' => 'https://example.com/canceled',
            ]);
            $this->fail('Expected an ApiException.');
        } catch (\Vatly\API\Exceptions\ApiException $exception) {
            $this->assertStringContainsString('products[1].trialDays', $exception->getMessage());
        }

        $this->assertSame(0, $this->httpClient->countRecordedSends());
    }

    public static function trialDaysBelowOneProvider(): array
    {
        return [
            'zero' => [0],
            'zero as string' => ['0'],
            'negative' => [-3],
        ];
    }

    /** @test */
    public function it_sends_trial_days_of_one_and_null(): void
    {
        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_dummy_id', 'resource' => 'checkout']);

        $this->client->checkouts->create([
            'products' => [
                ['id' => 'subscription_plan_abc', 'trialDays' => 1],
                ['id' => 'one_off_product_abc', 'trialDays' => null],
            ],
            'redirectUrlSuccess' => 'https://example.com/success',
            'redirectUrlCanceled' => 'https://example.com/canceled',
        ], ['idempotencyKey' => 'key-1']);

        $this->assertWasSentOnly(
            VatlyApiClient::HTTP_POST,
            self::API_ENDPOINT_URL.'/checkouts',
            [],
            '{"products":[{"id":"subscription_plan_abc","trialDays":1},{"id":"one_off_product_abc","trialDays":null}],"redirectUrlSuccess":"https:\/\/example.com\/success","redirectUrlCanceled":"https:\/\/example.com\/canceled"}'
        );
    }
}
