<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;
use Psr\Http\Message\ResponseInterface;

/**
 * GET https://www.mybring.com/modify-delivery/modifications/city?pnr={postalCode}&country={country}
 *
 * Bring's schema describes {"city": "OSLO"} but its example is the bare JSON
 * string "OSLO"; both are accepted. Returns null when neither is present.
 *
 * @extends AbstractJsonEndpoint<?string>
 */
final class CityEndpoint extends AbstractJsonEndpoint
{
    private readonly string $country;

    public function __construct(
        private readonly string $postalCode,
        Country|string $country,
    ) {
        $this->country = $country instanceof Country ? $country->value : $country;
        RecipientAddress::requireNonEmpty(self::class, ['postalCode' => $postalCode, 'country' => $this->country]);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return ModifyDeliveryApi::BASE_URL . '/modifications/city';
    }

    /** @return array<string, string> */
    #[\Override]
    protected function queryParameters(): array
    {
        return ['pnr' => $this->postalCode, 'country' => $this->country];
    }

    #[\Override]
    public function parseResponse(ResponseInterface $response): ?string
    {
        $body = trim((string) $response->getBody());
        if ($body !== '' && $body[0] === '"') {
            $decoded = json_decode($body, false);
            if (is_string($decoded)) {
                return $decoded;
            }
        }

        return parent::parseResponse($response);
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): ?string
    {
        return Json::string($decoded['city'] ?? null);
    }
}
