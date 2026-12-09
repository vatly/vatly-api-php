<?php

declare(strict_types=1);

namespace Vatly\Tests\API;

use Vatly\API\Exceptions\ApiException;
use Vatly\API\HttpClient\Idempotency\DefaultIdempotencyKeyGenerator;
use Vatly\API\VatlyApiClient;
use Vatly\Tests\BaseTestCase;

class VatlyApiClientIdempotencyTest extends BaseTestCase
{
    /** @test */
    public function auto_generates_idempotency_key_on_post_by_default()
    {
        $this->client->setIdempotencyKeyGenerator(new DefaultIdempotencyKeyGenerator());

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_123', 'resource' => 'checkout']);

        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'checkouts', '{"test":true}');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertArrayHasKey('Idempotency-Key', $headers);
        $this->assertEquals(16, strlen($headers['Idempotency-Key']));
    }

    /** @test */
    public function manual_key_overrides_generator()
    {
        $this->client->setIdempotencyKey('my-custom-key');

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_123', 'resource' => 'checkout']);

        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'checkouts', '{"test":true}');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertEquals('my-custom-key', $headers['Idempotency-Key']);
    }

    /** @test */
    public function manual_key_auto_resets_after_request()
    {
        $this->client->setIdempotencyKey('my-custom-key');

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_123', 'resource' => 'checkout']);

        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'checkouts', '{"test":true}');

        $this->assertNull($this->client->getIdempotencyKey());

        // Second request should use the generator, not the manual key
        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_456', 'resource' => 'checkout']);
        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'checkouts', '{"test":true}');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertEquals('fake-idempotency-key', $headers['Idempotency-Key']);
    }

    /** @test */
    public function manual_key_survives_a_get_and_applies_to_the_next_mutation()
    {
        $this->client->setIdempotencyKey('refund-order-123');

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'order_123', 'resource' => 'order']);
        $this->client->performHttpCall(VatlyApiClient::HTTP_GET, 'orders/order_123');

        $this->assertArrayNotHasKey('Idempotency-Key', $this->httpClient->lastSentHeaders());
        $this->assertSame('refund-order-123', $this->client->getIdempotencyKey());

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'refund_123', 'resource' => 'refund']);
        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'orders/order_123/refunds', '{}');

        $this->assertSame('refund-order-123', $this->httpClient->lastSentHeaders()['Idempotency-Key']);
        $this->assertNull($this->client->getIdempotencyKey());
    }

    /** @test */
    public function manual_key_is_used_up_by_a_failed_mutation()
    {
        $this->client->setIdempotencyKey('refund-order-123');

        $this->httpClient->setSendThrowsOnce(new ApiException('Vatly is unavailable.'));

        try {
            $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'orders/order_123/refunds', '{}');
            $this->fail('Expected an ApiException.');
        } catch (ApiException $exception) {
            $this->assertSame('refund-order-123', $this->httpClient->lastSentHeaders()['Idempotency-Key']);
        }

        $this->assertNull($this->client->getIdempotencyKey());

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'customer_123', 'resource' => 'customer']);
        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'customers', '{}');

        $this->assertSame('fake-idempotency-key', $this->httpClient->lastSentHeaders()['Idempotency-Key']);
    }

    /** @test */
    public function no_idempotency_key_header_on_get()
    {
        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_123', 'resource' => 'checkout']);

        $this->client->performHttpCall(VatlyApiClient::HTTP_GET, 'checkouts/checkout_123');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertArrayNotHasKey('Idempotency-Key', $headers);
    }

    /** @test */
    public function auto_generates_idempotency_key_on_delete_by_default()
    {
        // The Vatly API accepts Idempotency-Key on POST, PATCH, PUT and DELETE,
        // so we auto-key DELETE too.
        // This makes transient retries safe for cancel-style endpoints.
        $this->client->setIdempotencyKeyGenerator(new DefaultIdempotencyKeyGenerator());

        $this->httpClient->setSendReturnNull();

        $this->client->performHttpCall(VatlyApiClient::HTTP_DELETE, 'subscriptions/subscription_123');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertArrayHasKey('Idempotency-Key', $headers);
        $this->assertEquals(16, strlen($headers['Idempotency-Key']));
    }

    /** @test */
    public function manual_key_applies_to_delete()
    {
        $this->client->setIdempotencyKey('my-cancel-key');

        $this->httpClient->setSendReturnNull();

        $this->client->performHttpCall(VatlyApiClient::HTTP_DELETE, 'subscriptions/subscription_123');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertEquals('my-cancel-key', $headers['Idempotency-Key']);
    }

    /** @test */
    public function clear_generator_disables_auto_generation()
    {
        $this->client->clearIdempotencyKeyGenerator();

        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_123', 'resource' => 'checkout']);

        $this->client->performHttpCall(VatlyApiClient::HTTP_POST, 'checkouts', '{"test":true}');

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertArrayNotHasKey('Idempotency-Key', $headers);
    }

    /** @test */
    public function per_request_idempotency_key_via_request_headers()
    {
        $this->httpClient->setSendReturnObjectFromArray(['id' => 'checkout_123', 'resource' => 'checkout']);

        $this->client->performHttpCall(
            VatlyApiClient::HTTP_POST,
            'checkouts',
            '{"test":true}',
            ['Idempotency-Key' => 'per-request-key']
        );

        $headers = $this->httpClient->lastSentHeaders();
        $this->assertEquals('per-request-key', $headers['Idempotency-Key']);
    }
}
