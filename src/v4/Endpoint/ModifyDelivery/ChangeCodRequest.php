<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /modify-delivery/modifications/cod.
 *
 * Bring's schema requires shipmentNumber, newCodAmount (number),
 * changeCodFee (number) and currencyCode; its shorter request example only
 * shows the first two, but all four are sent. Change of cash on delivery is
 * only available for recipients in Norway.
 */
final class ChangeCodRequest
{
    public readonly float $newCodAmount;

    public readonly float $changeCodFee;

    public function __construct(
        public readonly string $shipmentNumber,
        float|int|string $newCodAmount,
        float|int|string $changeCodFee,
        public readonly string $currencyCode,
    ) {
        RecipientAddress::requireNonEmpty(self::class, ['shipmentNumber' => $shipmentNumber, 'currencyCode' => $currencyCode]);
        $this->newCodAmount = self::number('newCodAmount', $newCodAmount);
        $this->changeCodFee = self::number('changeCodFee', $changeCodFee);
    }

    /** @return array{changeCodFee: float, currencyCode: string, newCodAmount: float, shipmentNumber: string} */
    public function toArray(): array
    {
        return [
            'changeCodFee' => $this->changeCodFee,
            'currencyCode' => $this->currencyCode,
            'newCodAmount' => $this->newCodAmount,
            'shipmentNumber' => $this->shipmentNumber,
        ];
    }

    private static function number(string $field, float|int|string $value): float
    {
        if (is_string($value) && !is_numeric($value)) {
            throw new InvalidArgumentException(sprintf('ChangeCodRequest: %s must be numeric, got "%s".', $field, $value));
        }

        return (float) $value;
    }
}
