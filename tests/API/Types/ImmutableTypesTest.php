<?php

declare(strict_types=1);

namespace Vatly\Tests\API\Types;

use Error;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Vatly\API\Types\Address;
use Vatly\API\Types\Discount;
use Vatly\API\Types\Link;
use Vatly\API\Types\Mandate;
use Vatly\API\Types\Money;
use Vatly\API\Types\OrderLineData;
use Vatly\API\Types\OrderLineRelatedResources;
use Vatly\API\Types\PendingOneOffProductUpdate;
use Vatly\API\Types\PendingSubscriptionPlanUpdate;
use Vatly\API\Types\PortalSession;
use Vatly\API\Types\ScheduledSubscriptionUpdate;
use Vatly\API\Types\TaxSummaryCollection;
use Vatly\API\Types\TaxSummaryItem;
use Vatly\API\Types\TaxSummaryRate;
use Vatly\API\Webhooks\WebhookPayload;

class ImmutableTypesTest extends TestCase
{
    public function test_money_cannot_be_changed_after_hydration(): void
    {
        $money = Money::createResourceFromApiResult(['currency' => 'EUR', 'value' => '10.00']);

        $this->expectException(Error::class);
        /** @phpstan-ignore-next-line Writing is the point of the test. */
        $money->value = '0.01';
    }

    public function test_address_hydrates_through_its_constructor_and_cannot_be_changed(): void
    {
        $address = Address::createResourceFromApiResult(['city' => 'Amsterdam', 'country' => null]);

        $this->assertSame('Amsterdam', $address->city);
        $this->assertSame('', $address->country);
        $this->assertSame('', $address->email);

        $this->expectException(Error::class);
        /** @phpstan-ignore-next-line Writing is the point of the test. */
        $address->city = 'Utrecht';
    }

    public function test_a_tax_summary_collection_cannot_be_changed(): void
    {
        $collection = new TaxSummaryCollection([]);

        $this->expectException(Error::class);
        /** @phpstan-ignore-next-line Writing is the point of the test. */
        $collection->items[] = null;
    }

    /**
     * @dataProvider readOnlyClassProvider
     * @param class-string $class
     */
    public function test_every_public_property_is_readonly(string $class): void
    {
        $properties = (new ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC);

        $writable = array_values(array_map(
            static fn (ReflectionProperty $property): string => $property->getName(),
            array_filter($properties, static fn (ReflectionProperty $property): bool => ! $property->isReadOnly() && ! $property->isStatic()),
        ));

        $this->assertSame([], $writable);
    }

    /**
     * The value objects and webhook event DTOs the CHANGELOG lists as read-only.
     *
     * @return array<string, array{0: class-string}>
     */
    public static function readOnlyClassProvider(): array
    {
        $classes = [
            Address::class, Money::class, Link::class, Mandate::class, Discount::class,
            TaxSummaryCollection::class, TaxSummaryItem::class, TaxSummaryRate::class,
            OrderLineData::class, OrderLineRelatedResources::class, PortalSession::class,
            ScheduledSubscriptionUpdate::class, WebhookPayload::class,
            PendingOneOffProductUpdate::class, PendingSubscriptionPlanUpdate::class,
        ];

        foreach (glob(__DIR__ . '/../../../src/API/Webhooks/Events/*.php') ?: [] as $file) {
            $classes[] = 'Vatly\\API\\Webhooks\\Events\\' . basename($file, '.php');
        }

        $provided = [];
        foreach ($classes as $class) {
            $provided[$class] = [$class];
        }

        return $provided;
    }
}
