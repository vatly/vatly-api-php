<?php

namespace Vatly\API\Resources\Links;

use Vatly\API\Types\Link;

/**
 * @internal Hydrates links from API responses; not covered by semver.
 */
class LinksResourceFactory
{
    public static function createResourceFromApiResult($apiResult, BaseLinksResource $resource): BaseLinksResource
    {
        if (is_array($apiResult)) {
            $apiResult = (object) $apiResult;
        }

        if (! is_object($apiResult)) {
            throw new \InvalidArgumentException('Invalid API result');
        }

        foreach ($apiResult as $property => $value) {
            $link = is_array($value) ? (object) $value : $value;

            if (is_object($link) && isset($link->href) && is_string($link->href)) {
                $resource->{$property} = new Link($link->href, is_string($link->type ?? null) ? $link->type : '');
            } else {
                // A link in a shape the SDK doesn't know is kept as sent, never rejected.
                $resource->{$property} = $value;
            }
        }

        return $resource;
    }
}
