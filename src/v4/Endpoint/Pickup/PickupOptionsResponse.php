<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\Booking\ResponseValue;

/**
 * Response of GET /pickup/api/pickup-options (PickupOptionsResponse):
 * available pickup windows and, when a customer number was given, a price.
 */
final class PickupOptionsResponse
{
    /**
     * @param list<array{date: \DateTimeImmutable, from: string, to: string}> $pickupOptions
     *        date of the window; from/to are local times as Bring sends them ("08:00:00")
     * @param array{amountWithVAT: float, amountWithoutVAT: float, vat: float}|null $price
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly array $pickupOptions,
        public readonly ?array $price,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $options = [];
        foreach (ResponseValue::listOfMaps($decoded['pickupOptions'] ?? null) as $o) {
            $date = ResponseValue::string($o['date'] ?? null);
            $parsed = $date !== null ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
            if ($parsed === false) {
                continue;
            }
            $options[] = [
                'date' => $parsed,
                'from' => ResponseValue::string($o['from'] ?? null) ?? '',
                'to' => ResponseValue::string($o['to'] ?? null) ?? '',
            ];
        }

        $price = null;
        $p = ResponseValue::map($decoded['price'] ?? null);
        if ($p !== null) {
            $price = [
                'amountWithVAT' => ResponseValue::float($p['amountWithVAT'] ?? null) ?? 0.0,
                'amountWithoutVAT' => ResponseValue::float($p['amountWithoutVAT'] ?? null) ?? 0.0,
                'vat' => ResponseValue::float($p['vat'] ?? null) ?? 0.0,
            ];
        }

        return new self($options, $price, $decoded);
    }
}
