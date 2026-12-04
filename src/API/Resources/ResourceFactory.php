<?php

declare(strict_types=1);

namespace Vatly\API\Resources;

use ReflectionNamedType;
use ReflectionProperty;
use Vatly\API\Resources\Links\BaseLinksResource;
use Vatly\API\Resources\Links\LinksResourceFactory;
use Vatly\API\Types\Address;
use Vatly\API\Types\Discount;
use Vatly\API\Types\Mandate;
use Vatly\API\Types\Money;
use Vatly\API\Types\OrderLineRelatedResources;
use Vatly\API\Types\PendingOneOffProductUpdate;
use Vatly\API\Types\PendingSubscriptionPlanUpdate;
use Vatly\API\Types\ScheduledSubscriptionUpdate;
use Vatly\API\Types\TaxSummaryCollection;
use Vatly\API\VatlyApiClient;

/**
 * @internal Hydrates resources from API responses; not covered by semver.
 */
class ResourceFactory
{
    /**
     * Create resource object from Api result
     *
     * @template T of BaseResource
     * @param object $apiResult
     * @param T $resource
     *
     * @return T
     */
    public static function createResourceFromApiResult(object $apiResult, BaseResource $resource): BaseResource
    {
        /** @var array<string, mixed> $rawPayload */
        $rawPayload = (array) json_decode((string) json_encode($apiResult, JSON_PRESERVE_ZERO_FRACTION), true);
        $resource->setRawPayload($rawPayload);

        foreach ($apiResult as $property => $value) {
            // Fields the SDK doesn't declare are ignored here and stay readable through getRawPayload().
            if (! property_exists($resource, (string) $property)) {
                continue;
            }

            switch ($property) {
                case 'links':
                    try {
                        $rp = new ReflectionProperty(get_class($resource), 'links');
                        $rpType = $rp->getType();
                        if ($rpType instanceof ReflectionNamedType) {
                            $linksClass = $rpType->getName();
                        } else {
                            $linksClass = BaseLinksResource::class;
                        }
                    } catch (\ReflectionException $e) {
                        $linksClass = BaseLinksResource::class;
                    }

                    $resource->{$property} = LinksResourceFactory::createResourceFromApiResult($value, new $linksClass);

                    break;

                case 'customerDetails':
                case 'billingAddress':
                case 'shippingAddress':
                    $resource->{$property} = Address::createResourceFromApiResult($value);

                    break;

                case 'price':
                case 'basePrice':
                case 'taxAmount':
                case 'amount':
                case 'settlementAmount':
                case 'total':
                case 'subtotal':
                case 'reversedSubtotal':
                case 'refundableSubtotal':
                    $resource->{$property} = Money::createResourceFromApiResult($value);

                    break;

                case 'taxSummary':
                case 'taxes':
                    $resource->{$property} = TaxSummaryCollection::createResourceFromApiResult($value);

                    break;

                case 'mandate':
                    $resource->{$property} = null === $value
                        ? null
                        : Mandate::createResourceFromApiResult($value);

                    break;

                case 'scheduledUpdate':
                    $resource->{$property} = null === $value
                        ? null
                        : ScheduledSubscriptionUpdate::createResourceFromApiResult($value);

                    break;

                case 'discounts':
                    $resource->{$property} = Discount::createListFromApiResult($value);

                    break;

                case 'metadata':
                case 'object':
                    $resource->{$property} = null === $value
                        ? null
                        : json_decode((string) json_encode($value, JSON_PRESERVE_ZERO_FRACTION), true);

                    break;

                case 'pendingUpdates':
                    if (null === $value) {
                        $resource->{$property} = null;
                    } elseif ($resource instanceof SubscriptionPlan) {
                        $resource->{$property} = PendingSubscriptionPlanUpdate::createResourceFromApiResult($value);
                    } elseif ($resource instanceof OneOffProduct) {
                        $resource->{$property} = PendingOneOffProductUpdate::createResourceFromApiResult($value);
                    } else {
                        $resource->{$property} = $value;
                    }

                    break;

                case 'relatedResources':
                    $resource->{$property} = null === $value
                        ? null
                        : OrderLineRelatedResources::createResourceFromApiResult($value);

                    break;

                default:
                    $resource->{$property} = $value;

                    break;
            }
        }

        return $resource;
    }

    /**
     * @param \Vatly\API\VatlyApiClient $client
     * @param array $input
     * @param string $resourceClass
     * @param object|null $links
     * @param string|null $resourcePageClass
     * @return mixed
     */
    public static function createCursorResourceCollection(
        VatlyApiClient $client,
        array $input,
        string $resourceClass,
        ?object $links = null,
        ?string $resourcePageClass = null
    ) {
        if (null === $resourcePageClass) {
            $resourcePageClass = $resourceClass.'Collection';
        }

        $data = new $resourcePageClass($client, count($input), $links);
        foreach ($input as $item) {
            $data[] = static::createResourceFromApiResult($item, new $resourceClass($client));
        }

        return $data;
    }
}
