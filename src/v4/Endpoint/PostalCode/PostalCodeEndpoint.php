<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PostalCode;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/shippingguide/api/postalCode.json?pnr={postalCode}&country={country}
 *
 * Legacy, undocumented lookup that Bring still serves (without
 * authentication). Its replacement is the Postal Code API,
 * GET https://api.bring.com/address/api/{country-code}/postal-codes/{postal-code}.
 * The ".json" suffix is kept on purpose: without it this path answers
 * 401 to anonymous calls, so the suffix-less form is not known to work.
 *
 * @deprecated Use {@see \Bring\Api\Endpoint\Address\PostalCodeLookupEndpoint}
 *             (via {@see \Bring\Api\Endpoint\Address\AddressApi::postalCode()}).
 *
 * @extends AbstractJsonEndpoint<PostalCodeResponse>
 */
final class PostalCodeEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly string $postalCode,
        private readonly ?Country $country = null,
    ) {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/shippingguide/api/postalCode.json';
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        $q = ['pnr' => $this->postalCode];
        if ($this->country !== null) {
            $q['country'] = $this->country->value;
        }

        return $q;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PostalCodeResponse
    {
        return PostalCodeResponse::fromArray($decoded, $this->postalCode);
    }
}
