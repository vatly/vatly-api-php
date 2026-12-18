<?php

namespace Vatly\API\Types;

class Link
{
    public readonly string $href;
    public readonly string $type;


    /**
     * @internal The SDK builds this from API responses; this constructor may gain arguments in any position.
     */
    public function __construct(string $href, string $type)
    {
        $this->href = $href;
        $this->type = $type;
    }
}
