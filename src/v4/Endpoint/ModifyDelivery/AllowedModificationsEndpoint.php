<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/modify-delivery/allowed-modification?q={shipmentNumber}&language={language}
 *
 * @extends AbstractJsonEndpoint<AllowedModificationsResponse>
 */
final class AllowedModificationsEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly string $shipmentNumber,
        private readonly ?string $language = null,
    ) {
        if (trim($shipmentNumber) === '') {
            throw new InvalidArgumentException('AllowedModificationsEndpoint: shipmentNumber must not be empty.');
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return ModifyDeliveryApi::BASE_URL . '/allowed-modification';
    }

    /** @return array<string, string> */
    #[\Override]
    protected function queryParameters(): array
    {
        $q = ['q' => $this->shipmentNumber];
        if ($this->language !== null && $this->language !== '') {
            $q['language'] = $this->language;
        }

        return $q;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): AllowedModificationsResponse
    {
        return AllowedModificationsResponse::fromArray($decoded);
    }
}
