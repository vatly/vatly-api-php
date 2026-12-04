<?php

declare(strict_types=1);

namespace Vatly\API\Resources;

use Vatly\API\Resources\Links\BaseLinksResource;
use Vatly\API\VatlyApiClient;

/**
 * A resource from the Vatly API.
 *
 * Its declared properties are typed. A field the API sends that the SDK does
 * not declare yet is not set on the resource; read it from
 * {@see getRawPayload()}, which holds the JSON exactly as the API sent it.
 *
 * @property BaseLinksResource $links
 */
abstract class BaseResource
{
    /**
     * @var \Vatly\API\VatlyApiClient
     */
    protected VatlyApiClient $apiClient;

    public string $id;

    /**
     * @var array<string, mixed>
     */
    private array $rawPayload = [];

    public function __construct(VatlyApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    /**
     * The resource as the API sent it: the decoded JSON, including fields this
     * version of the SDK does not declare yet. Empty for a resource that was
     * not built from an API response.
     *
     * @return array<string, mixed>
     */
    public function getRawPayload(): array
    {
        return $this->rawPayload;
    }

    /**
     * @internal Set by ResourceFactory; not covered by semver.
     *
     * @param array<string, mixed> $rawPayload
     */
    public function setRawPayload(array $rawPayload): void
    {
        $this->rawPayload = $rawPayload;
    }
}
