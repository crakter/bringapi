<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * One entry of confirmation.packages in a booking response
 * (ResponseDtoPackage).
 */
final class BookedPackage
{
    public function __construct(
        public readonly string $packageNumber,
        public readonly ?string $correlationId = null,
        public readonly ?string $labelFreeCode = null,
        public readonly ?string $qrCodeLink = null,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): ?self
    {
        $number = ResponseValue::string($a['packageNumber'] ?? null);
        if ($number === null) {
            return null;
        }

        return new self(
            packageNumber: $number,
            correlationId: ResponseValue::string($a['correlationId'] ?? null),
            labelFreeCode: ResponseValue::string($a['labelFreeCode'] ?? null),
            qrCodeLink: ResponseValue::string($a['qrCodeLink'] ?? null),
        );
    }
}
