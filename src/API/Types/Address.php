<?php

namespace Vatly\API\Types;

/**
 * @immutable
 */
class Address
{
    /**
     * @internal The SDK builds this from API responses; this constructor may gain arguments in any position.
     */
    public function __construct(
        public readonly string $fullName = '',
        public readonly string $streetAndNumber = '',
        public readonly string $streetAdditional = '',
        public readonly string $postalCode = '',
        public readonly string $city = '',
        public readonly string $region = '',
        public readonly string $country = '',
        public readonly string $companyName = '',
        public readonly string $taxId = '',
        public readonly string $email = '',
    ) {
        //
    }

    /**
     * @param object|array<string, mixed> $value
     */
    public static function createResourceFromApiResult($value): Address
    {
        if (is_array($value)) {
            $value = (object) $value;
        }

        return new self(
            fullName: (string) ($value->fullName ?? ''),
            streetAndNumber: (string) ($value->streetAndNumber ?? ''),
            streetAdditional: (string) ($value->streetAdditional ?? ''),
            postalCode: (string) ($value->postalCode ?? ''),
            city: (string) ($value->city ?? ''),
            region: (string) ($value->region ?? ''),
            country: (string) ($value->country ?? ''),
            companyName: (string) ($value->companyName ?? ''),
            taxId: (string) ($value->taxId ?? ''),
            email: (string) ($value->email ?? ''),
        );
    }
}
