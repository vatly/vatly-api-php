<?php

declare(strict_types=1);

namespace Vatly\API\Exceptions;

use UnexpectedValueException;

/**
 * A {@see \Vatly\API\Types\Money} value cannot be converted to integer minor
 * units without losing or misplacing part of it: it has more decimals than its
 * currency, `toCents()` was called on a currency that does not have two
 * decimals, or the result does not fit in an integer.
 */
class MoneyConversionException extends UnexpectedValueException implements VatlyException
{
}
