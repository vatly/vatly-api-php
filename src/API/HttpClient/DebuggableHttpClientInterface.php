<?php

declare(strict_types=1);

namespace Vatly\API\HttpClient;

/**
 * An HTTP client with a debugging mode, in which the attempted request is
 * included in the ApiException. Implement it next to {@see HttpClientInterface}
 * to support `VatlyApiClient::enableDebugging()`. The built-in cURL client
 * does not.
 */
interface DebuggableHttpClientInterface
{
    public function enableDebugging(): void;

    public function disableDebugging(): void;
}
