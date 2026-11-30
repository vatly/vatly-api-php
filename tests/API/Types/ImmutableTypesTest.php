<?php

declare(strict_types=1);

namespace Vatly\Tests\API\Types;

use Error;
use PHPUnit\Framework\TestCase;
use Vatly\API\Types\Address;
use Vatly\API\Types\Money;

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
}
