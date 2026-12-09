<?php

declare(strict_types=1);

namespace Vatly\API\HttpClient;

use Composer\CaBundle\CaBundle;
use Vatly\API\Exceptions\ApiException;
use Vatly\API\Exceptions\CurlConnectTimeoutException;
use Vatly\API\Support\LoopbackHost;
use Vatly\API\VatlyApiClient;

class CurlHttpClient implements HttpClientInterface
{
    /**
     * Default response timeout (in seconds).
     */
    public const DEFAULT_TIMEOUT = 10;

    /**
     * Default connect timeout (in seconds).
     */
    public const DEFAULT_CONNECT_TIMEOUT = 2;

    /**
     * The maximum number of retries
     */
    public const MAX_RETRIES = 5;

    /**
     * The amount of milliseconds the delay is being increased with on each retry.
     */
    public const DELAY_INCREASE_MS = 1000;

    /**
     * Make a http request.
     *
     * @param string $httpMethod
     * @param string $url
     * @param array $headers
     * @param ?string $httpBody
     * @return object|null
     * @throws \Vatly\API\Exceptions\ApiException
     * @throws \Vatly\API\Exceptions\CurlConnectTimeoutException
     */
    public function send(string $httpMethod, string $url, array $headers, ?string $httpBody): ?object
    {
        for ($i = 0; $i <= self::MAX_RETRIES; $i++) {
            usleep($i * self::DELAY_INCREASE_MS * 1000);

            try {
                return $this->attemptRequest($httpMethod, $url, $headers, $httpBody);
            } catch (CurlConnectTimeoutException $e) {
                // Nothing
            }
        }

        throw new CurlConnectTimeoutException(
            "Unable to connect to Vatly. Maximum number of retries (". self::MAX_RETRIES .") reached."
        );
    }

    /**
     * @param string $httpMethod
     * @param string $url
     * @param array $headers
     * @param string $httpBody
     * @return object|null
     * @throws \Vatly\API\Exceptions\ApiException
     */
    protected function attemptRequest(string $httpMethod, string $url, array $headers, ?string $httpBody): ?object
    {
        $curl = curl_init($url);
        $headers["Content-Type"] = "application/json";

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $this->parseHeaders($headers));
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, self::DEFAULT_CONNECT_TIMEOUT);
        curl_setopt($curl, CURLOPT_TIMEOUT, self::DEFAULT_TIMEOUT);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_CAINFO, CaBundle::getBundledCaBundlePath());
        // Only https leaves this machine; plain http is allowed for a local API only.
        curl_setopt($curl, CURLOPT_PROTOCOLS, LoopbackHost::isLoopbackUrl($url) ? CURLPROTO_HTTPS | CURLPROTO_HTTP : CURLPROTO_HTTPS);

        $responseHeaders = [];
        curl_setopt($curl, CURLOPT_HEADERFUNCTION, function ($curl, string $headerLine) use (&$responseHeaders): int {
            $parts = explode(':', $headerLine, 2);

            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }

            return strlen($headerLine);
        });

        switch ($httpMethod) {
            case VatlyApiClient::HTTP_POST:
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS,  $httpBody);

                break;
            case VatlyApiClient::HTTP_GET:
                break;
            case VatlyApiClient::HTTP_PATCH:
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH');
                curl_setopt($curl, CURLOPT_POSTFIELDS, $httpBody);

                break;
            case VatlyApiClient::HTTP_DELETE:
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'DELETE');
                curl_setopt($curl, CURLOPT_POSTFIELDS,  $httpBody);

                break;
            default:
                throw new \Vatly\API\Exceptions\InvalidArgumentException("Invalid http method: ". $httpMethod);
        }

        $startTime = microtime(true);
        $response = curl_exec($curl);
        $endTime = microtime(true);

        if ($response === false) {
            $executionTime = $endTime - $startTime;
            $curlErrorNumber = curl_errno($curl);
            $curlErrorMessage = "Curl error: " . curl_error($curl);

            // The server may have processed a request it sent no response to, so
            // only resend it when the API can dedupe it or it changes nothing.
            // A timeout past the connect timeout may have sent the request too.
            $mayHaveReachedTheApi = $curlErrorNumber === \CURLE_GOT_NOTHING
                || ($curlErrorNumber === \CURLE_OPERATION_TIMEOUTED && $executionTime > self::DEFAULT_CONNECT_TIMEOUT + 1);

            if ($mayHaveReachedTheApi && ! $this->isSafeToResend($httpMethod, $headers)) {
                throw new ApiException($curlErrorMessage);
            }

            if ($this->isConnectTimeoutError($curlErrorNumber, $executionTime)) {
                throw new CurlConnectTimeoutException("Unable to connect to Vatly. " . $curlErrorMessage);
            }

            throw new ApiException($curlErrorMessage);
        }

        $statusCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return $this->parseResponseBody($response, $statusCode, $responseHeaders);
    }

    /**
     * A GET changes nothing, and the API dedupes a mutation on its Idempotency-Key.
     *
     * @param array<string, string> $headers
     */
    private function isSafeToResend(string $httpMethod, array $headers): bool
    {
        if ($httpMethod === VatlyApiClient::HTTP_GET) {
            return true;
        }

        foreach ($headers as $name => $value) {
            if (strtolower((string) $name) === 'idempotency-key' && $value !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * The version number for the underlying http client, if available.
     * @example Guzzle/6.3
     *
     * @return string
     */
    public function versionString(): string
    {
        return 'curl/' . (curl_version()['version'] ?? '*');
    }

    /**
     * @param int $curlErrorNumber
     * @param string|float $executionTime
     * @return bool
     */
    protected function isConnectTimeoutError(int $curlErrorNumber, $executionTime): bool
    {
        $connectErrors = [
            \CURLE_COULDNT_RESOLVE_HOST => true,
            \CURLE_COULDNT_CONNECT => true,
            \CURLE_SSL_CONNECT_ERROR => true,
            \CURLE_GOT_NOTHING => true,
        ];

        if (isset($connectErrors[$curlErrorNumber])) {
            return true;
        };

        if ($curlErrorNumber === \CURLE_OPERATION_TIMEOUTED) {
            if ($executionTime > self::DEFAULT_TIMEOUT) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * @param array<string, string> $responseHeaders Lower-cased header names.
     * @throws \Vatly\API\Exceptions\ApiException An {@see ApiException::fromResponse()} subclass for an error status.
     */
    protected function parseResponseBody(string $response, int $statusCode, array $responseHeaders = []): ?object
    {
        if ($statusCode >= 400) {
            throw ApiException::fromResponse($statusCode, $response, $responseHeaders);
        }

        if ($response === '') {
            if ($statusCode === VatlyApiClient::HTTP_NO_CONTENT) {
                return null;
            }

            throw new ApiException("No response body found (HTTP status {$statusCode}).");
        }

        $body = json_decode($response);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_object($body)) {
            throw new ApiException("Unable to decode the Vatly API response (HTTP status {$statusCode}).");
        }

        if (isset($body->error)) {
            throw ApiException::fromResponse($statusCode, $response, $responseHeaders);
        }

        return $body;
    }

    protected function parseHeaders(array $headers): array
    {
        $result = [];

        foreach ($headers as $key => $value) {
            $result[] = $key .': ' . $value;
        }

        return $result;
    }
}
