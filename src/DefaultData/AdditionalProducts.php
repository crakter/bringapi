<?php

declare(strict_types=1);

/*
 * This file is part of the BringApi package.
 *
 * (c) Martin Madsen <crakter@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Crakter\BringApi\DefaultData;

use Crakter\BringApi\Exception\ProductAppliesToNotAllowedException;
use ReflectionClass;

/**
 * BringApi AdditionalProducts
 *
 * Specify which additonal products are available by Bring Api
 *
 * Quick example: <code>AdditionalProducts::COD</code>
 *
 * Note: these are the old string codes. Bring now identifies value-added
 * services by numeric codes (e.g. 1000 Cash on delivery for Norwegian domestic services);
 * see https://developer.bring.com/api/services/ for the current list and
 * the services each one applies to. This class is not maintained further.
 *
 * @author Martin Madsen <crakter@gmail.com>
 */
abstract class AdditionalProducts
{
    use \Crakter\BringApi\Traits\Validate;

    public const ENOTIFICATION = 'EVARSLING';
    public const COD = 'POSTOPPKRAV';
    public const SATURDAYDELIVERY = 'LORDAGSUTKJORING';
    public const ENVELOPE = 'ENVELOPE';
    public const ADVISEMENT = 'ADVISERING';
    public const PICKUP_POINT = 'PICKUP_POINT';
    public const EVE_DELIVERY = 'EVE_DELIVERY';

    public const ALLOWEDMETHOD = [
        'EVARSLING' => [
            'BPAKKE_DOR-DOR',
            'SERVICEPAKKE',
            'EKSPRESS09',
        ],
        'POSTOPPKRAV' => [
            'A-POST',
            'B-POST',
            'BPAKKE_DOR-DOR',
            'SERVICEPAKKE',
            'PA_DOREN',
            'EKSPRESS09',
        ],
        'LORDAGSUTKJORING' => [
            'EKSPRESS09',
        ],
        'ENVELOPE' => [
            'EXPRESS_INTERNATIONAL_0900',
            'EXPRESS_INTERNATIONAL_1200',
            'EXPRESS_INTERNATIONAL',
        ],
        'ADVISERING' => [
            'CARGO_GROUPAGE',
        ],
        'PICKUP_POINT' => [
            'PICKUP_PARCEL',
            'PICKUP_PARCEL_BULK',
        ],
        'EVE_DELIVERY' => [
            'CARGO',
            'CARGO_GROUPAGE',
        ],
    ];

    /**
     * Check if Additonal Product is available for product
     * @param  string $name    name of additional product
     * @param  string $product name of product
     * @return bool   true/false
     */
    public static function hasAppliesTo(string $name, string $product): bool
    {
        $class = new ReflectionClass(self::class);
        if (
            isset($class->getConstant('ALLOWEDMETHOD')[$name]) &&
            in_array($product, $class->getConstant('ALLOWEDMETHOD')[$name])
        ) {
            return true;
        }
        throw new ProductAppliesToNotAllowedException(
            sprintf('$name(%s) with $product(%s) is not allowed by Bring API in %s', $name, $product, $class->getName()),
        );
    }
}
