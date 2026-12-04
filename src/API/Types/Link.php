<?php

namespace Vatly\API\Types;

class Link
{
    public readonly string $href;
    public readonly string $type;


    public function __construct(string $href, string $type)
    {
        $this->href = $href;
        $this->type = $type;
    }
}
