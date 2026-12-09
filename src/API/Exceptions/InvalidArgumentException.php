<?php

declare(strict_types=1);

namespace Vatly\API\Exceptions;

/**
 * An argument the SDK refuses before sending a request, such as an ID with the
 * wrong prefix or a webhook payload that is not valid JSON. It is still a
 * PHP `\InvalidArgumentException`, so existing catches keep working.
 */
class InvalidArgumentException extends \InvalidArgumentException implements VatlyException
{
}
