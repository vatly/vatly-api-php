<?php

namespace Vatly\API\Types;

use Vatly\API\Exceptions\MoneyConversionException;

/**
 * An amount of money. `value` is the exact decimal string the API sent, with as
 * many decimals as it has (`"17.35"` EUR, `"100"` JPY); it is never rounded.
 */
class Money
{
    /**
     * @example "EUR"
     */
    public readonly string $currency;

    /**
     * @example "100.00"
     */
    public readonly string $value;

    public function __construct(string $currency, string $value)
    {
        $this->currency = $currency;
        $this->value = $value;
    }

    public static function createResourceFromApiResult($value): Money
    {
        if (is_array($value)) {
            $value = (object) $value;
        }

        return new self($value->currency, $value->value);
    }

    /**
     * The amount in the currency's minor units, using the currency's own number
     * of decimals: `"17.35"` EUR is `1735`, `"100"` JPY is `100`, `"1.250"` KWD
     * is `1250`.
     *
     * Uses integer math, never floats. Trailing zeros beyond the currency's
     * decimals are fine (`"17.350"` EUR is `1735`); any other extra decimal
     * throws instead of being dropped.
     *
     * @throws MoneyConversionException When the value has more decimals than the
     *                                  currency, or does not fit in an integer.
     */
    public function toMinorUnits(): int
    {
        return $this->convertToMinorUnits(self::currencyDecimals($this->currency));
    }

    /**
     * The amount in cents: `"17.35"` is `1735`. Only for currencies with two
     * decimals, such as EUR and USD; use {@see toMinorUnits()} for any currency.
     *
     * @throws MoneyConversionException When the currency does not have two
     *                                  decimals, or the value has more than two
     *                                  (other than trailing zeros).
     */
    public function toCents(): int
    {
        $decimals = self::currencyDecimals($this->currency);

        if ($decimals !== 2) {
            throw new MoneyConversionException(sprintf(
                '%s has %d decimals, so it has no cents; use toMinorUnits().',
                $this->currency,
                $decimals,
            ));
        }

        return $this->convertToMinorUnits(2);
    }

    private function convertToMinorUnits(int $decimals): int
    {
        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $this->value, $parts) !== 1) {
            throw new MoneyConversionException("Not a decimal amount: '{$this->value}'.");
        }

        $fraction = rtrim($parts[3] ?? '', '0');

        if (strlen($fraction) > $decimals) {
            throw new MoneyConversionException(sprintf(
                '%s %s has more decimals than the %d the currency has.',
                $this->value,
                $this->currency,
                $decimals,
            ));
        }

        $digits = ltrim($parts[2].str_pad($fraction, $decimals, '0'), '0');
        $digits = $digits === '' ? '0' : $digits;

        if (bccomp($digits, (string) PHP_INT_MAX) > 0) {
            throw new MoneyConversionException("{$this->value} {$this->currency} does not fit in an integer.");
        }

        return $parts[1] === '-' ? -(int) $digits : (int) $digits;
    }

    /**
     * The currency's number of decimals (ISO 4217 minor units), from ICU.
     */
    private static function currencyDecimals(string $currency): int
    {
        $formatter = new \NumberFormatter('en@currency='.strtoupper($currency), \NumberFormatter::CURRENCY);

        return (int) $formatter->getAttribute(\NumberFormatter::FRACTION_DIGITS);
    }
}
