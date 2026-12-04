<?php

declare(strict_types=1);

namespace Vatly\Tests\API\Types;

use PHPUnit\Framework\TestCase;
use Vatly\API\Exceptions\MoneyConversionException;
use Vatly\API\Exceptions\VatlyException;
use Vatly\API\Types\Money;

class MoneyTest extends TestCase
{
    /**
     * @dataProvider centsProvider
     */
    public function test_it_converts_decimal_value_to_integer_cents(string $value, int $expected): void
    {
        $money = new Money('EUR', $value);

        $this->assertSame($expected, $money->toCents());
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public function centsProvider(): array
    {
        return [
            'whole with two decimals' => ['100.00', 10000],
            'typical amount' => ['17.35', 1735],
            'sub-euro' => ['0.99', 99],
            'zero' => ['0.00', 0],
            'integer without decimals' => ['42', 4200],
            'single decimal digit' => ['5.5', 550],
            'trailing zeros beyond two decimals' => ['17.350', 1735],
            'negative amount' => ['-12.50', -1250],
            'negative without decimals' => ['-7', -700],
            'large amount' => ['1000000.01', 100000001],
        ];
    }

    /**
     * @dataProvider minorUnitsProvider
     */
    public function test_it_converts_to_minor_units_with_the_currency_decimals(string $currency, string $value, int $expected): void
    {
        $this->assertSame($expected, (new Money($currency, $value))->toMinorUnits());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: int}>
     */
    public function minorUnitsProvider(): array
    {
        return [
            'EUR' => ['EUR', '17.35', 1735],
            'USD negative' => ['USD', '-12.50', -1250],
            'JPY has no decimals' => ['JPY', '100', 100],
            'JPY with zero decimals sent' => ['JPY', '100.00', 100],
            'KWD has three decimals' => ['KWD', '1.25', 1250],
            'lower-case currency' => ['kwd', '0.005', 5],
        ];
    }

    /**
     * @dataProvider lossyProvider
     */
    public function test_it_throws_instead_of_losing_part_of_the_amount(string $currency, string $value, string $method): void
    {
        $this->expectException(MoneyConversionException::class);

        (new Money($currency, $value))->{$method}();
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public function lossyProvider(): array
    {
        return [
            'cents of a third decimal' => ['EUR', '17.355', 'toCents'],
            'minor units of a third decimal' => ['EUR', '17.355', 'toMinorUnits'],
            'cents of JPY' => ['JPY', '100', 'toCents'],
            'cents of KWD' => ['KWD', '1.250', 'toCents'],
            'a fraction of a yen' => ['JPY', '100.5', 'toMinorUnits'],
            'too large for an integer' => ['EUR', '92233720368547758.08', 'toMinorUnits'],
            'not a decimal' => ['EUR', '1e3', 'toMinorUnits'],
        ];
    }

    public function test_a_conversion_failure_is_a_vatly_exception(): void
    {
        $this->expectException(VatlyException::class);

        (new Money('JPY', '100'))->toCents();
    }
}
