<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PostalCode;

use Bring\Api\Enum\Country;
use Bring\Api\Http\Transport;

/**
 * Legacy Bring postal-code lookup (/shippingguide/api/postalCode.json),
 * kept for compatibility. It is not delegated to the Postal Code API:
 * that API needs authentication, may return several cities per postal
 * code and rejects malformed codes with HTTP 400 instead of valid=false,
 * so {@see PostalCodeResponse} could not keep its meaning.
 *
 * @deprecated Use {@see \Bring\Api\Endpoint\Address\AddressApi::postalCode()}
 *             (https://developer.bring.com/api/postal-code/).
 */
final class PostalCodeApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    public function lookup(string $postalCode, ?Country $country = null): PostalCodeResponse
    {
        return $this->transport->send(new PostalCodeEndpoint($postalCode, $country));
    }
}
