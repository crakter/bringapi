<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * consignments[].customsInformation — the current customs format of the
 * Booking API (replaces product.ediCustomsDeclarations; Bring answers
 * BOOK-INPUT-099 "Please use the newer 'customsInformation' field" to the
 * old one). Importer/exporter parties go on the {@see Consignment}.
 *
 * Bring's schema marks consent and natureOfCargo as required, but its
 * NVIT example (type "NVIT", Norwegian goods in transit) sends neither,
 * so both are optional here.
 *
 * @see https://developer.bring.com/api/booking/customs/
 */
final class CustomsInformation
{
    /**
     * @param list<CustomsDeclaration> $customsDeclarations
     * @param bool|null   $consent             confirms the consignment holds no dangerous or prohibited goods
     * @param string|null $natureOfCargoDetail required when $natureOfCargo is OTHER
     * @param string|null $voec                VOEC number for imports to Norway (SALE_OF_GOODS only)
     * @param string|null $ioss                IOSS number "IMxxxxxxxxxx" for exports from Norway (SALE_OF_GOODS only)
     * @param string|null $type                customs type indicator, e.g. "NVIT"
     */
    public function __construct(
        public readonly array $customsDeclarations,
        public readonly ?NatureOfCargo $natureOfCargo = null,
        public readonly ?bool $consent = null,
        public readonly ?string $natureOfCargoDetail = null,
        public readonly ?string $voec = null,
        public readonly ?string $ioss = null,
        public readonly ?string $type = null,
    ) {
        if ($customsDeclarations === []) {
            throw new InvalidArgumentException('CustomsInformation: at least one customs declaration is required.');
        }
        if ($natureOfCargo === NatureOfCargo::OTHER && ($natureOfCargoDetail === null || trim($natureOfCargoDetail) === '')) {
            throw new InvalidArgumentException('CustomsInformation: natureOfCargoDetail is required when natureOfCargo is OTHER.');
        }
        if ($natureOfCargo === null && $natureOfCargoDetail !== null) {
            throw new InvalidArgumentException('CustomsInformation: natureOfCargoDetail needs a natureOfCargo type.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $a = [
            'customsDeclarations' => array_map(
                static fn (CustomsDeclaration $d): array => $d->toArray(),
                $this->customsDeclarations,
            ),
        ];
        if ($this->natureOfCargo !== null) {
            $a['natureOfCargo'] = ['type' => $this->natureOfCargo->value];
            if ($this->natureOfCargoDetail !== null) {
                $a['natureOfCargo']['detail'] = $this->natureOfCargoDetail;
            }
        }

        return $a + array_filter([
            'consent' => $this->consent,
            'voec' => $this->voec,
            'ioss' => $this->ioss,
            'type' => $this->type,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
