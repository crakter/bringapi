<?php

declare(strict_types=1);

namespace Bring\Api\Dto;

/**
 * A package of a Booking API consignment (the "package" schema).
 */
final class Package
{
    /**
     * @param int|float   $weightInKg      decimals allowed (Bring: number <double>), e.g. 1.1
     * @param int|float|null $volumeInDm3  cubic decimetres; Cargo may give this instead of dimensions
     * @param string|null $packageType     e.g. "pallet", "hd_half", "ox_container" (Cargo, Home Delivery, Supply Base Logistics)
     * @param int|null    $numberOfItems   items within the package (Cargo, Supply Base Logistics, Home Delivery)
     * @param string|null $containerId     required for Supply Base Logistics
     * @param bool|null   $isStackable     applies when packageType is a pallet
     * @param int|null    $numberOfPallets Cargo
     * @param int|float|null $loadMeters   Cargo, at most 49.9
     */
    public function __construct(
        public readonly int|float $weightInKg,
        public readonly ?Dimensions $dimensions = null,
        public readonly ?string $goodsDescription = null,
        public readonly ?string $correlationId = null,
        public readonly int|float|null $volumeInDm3 = null,
        public readonly ?string $packageType = null,
        public readonly ?int $numberOfItems = null,
        public readonly ?string $containerId = null,
        public readonly ?bool $isStackable = null,
        public readonly ?int $numberOfPallets = null,
        public readonly int|float|null $loadMeters = null,
        public readonly ?string $consolidatedPalletId = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $a = ['weightInKg' => $this->weightInKg];
        if ($this->dimensions !== null) {
            $a['dimensions'] = $this->dimensions->toArray();
        }

        return $a + array_filter([
            'goodsDescription' => $this->goodsDescription,
            'correlationId' => $this->correlationId,
            'volumeInDm3' => $this->volumeInDm3,
            'packageType' => $this->packageType,
            'numberOfItems' => $this->numberOfItems,
            'containerId' => $this->containerId,
            'isStackable' => $this->isStackable,
            'numberOfPallets' => $this->numberOfPallets,
            'loadMeters' => $this->loadMeters,
            'consolidatedPalletId' => $this->consolidatedPalletId,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
