<?php

declare(strict_types=1);

namespace Vatly\API\HttpClient;

/**
 * Sends requests to the Vatly API. Implement it to use your own HTTP client;
 * implement {@see DebuggableHttpClientInterface} as well if it has a debugging mode.
 */
interface HttpClientInterface
{
    public function send(
        string $httpMethod,
        string $url,
        array $headers,
        ?string $httpBody
    ): ?object;

    /**
     * The version number for the underlying http client, if available.
     * @example Guzzle/6.3
     *
     * @return string
     */
    public function versionString(): string;
}
