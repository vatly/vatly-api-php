<?php

declare(strict_types=1);

namespace Vatly\API\Exceptions;

/**
 * The Vatly API answered `503`: it is temporarily unavailable, or creating
 * checkouts is paused. The request was refused before it was processed: nothing
 * was done and nothing was stored under its `Idempotency-Key`. Retrying the same
 * request with the same key after {@see getRetryAfter()} seconds is safe.
 */
class ServiceUnavailableException extends ApiException
{
}
