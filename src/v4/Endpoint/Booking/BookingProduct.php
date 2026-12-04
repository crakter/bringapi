<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Product;

final class BookingProduct
{
    /**
     * @param Product                 $id
     * @param list<AdditionalService|BookingAdditionalService|string> $additionalServices
     *        enum cases and raw codes are sent as {"id": code}; use {@see BookingAdditionalService}
     *        for services that need extra attributes (cash on delivery, dangerous goods, ...)
     * @param array<string, mixed>    $customsDeclaration  deprecated: product.customsDeclaration is not part of
     *                                                     Bring's schema; use {@see Consignment::$customsInformation}
     */
    public function __construct(
        public readonly Product $id,
        public readonly array $additionalServices = [],
        /** @deprecated use {@see Consignment::$customsInformation} (Bring: BOOK-INPUT-099) */
        public readonly array $customsDeclaration = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        // Booking API wants the numeric service code in product.id, not the
        // string enum value the Shipping Guide uses (see Product::bookingProductId
        // for the why). Falls back to the string value for products without a
        // known numeric mapping.
        $a = ['id' => $this->id->bookingProductId()];
        if ($this->additionalServices !== []) {
            $a['additionalServices'] = array_map(
                static fn (AdditionalService|BookingAdditionalService|string $s): array => match (true) {
                    $s instanceof BookingAdditionalService => $s->toArray(),
                    $s instanceof AdditionalService => ['id' => $s->value],
                    default => ['id' => $s],
                },
                $this->additionalServices,
            );
        }
        if ($this->customsDeclaration !== []) {
            $a['customsDeclaration'] = $this->customsDeclaration;
        }

        return $a;
    }
}
