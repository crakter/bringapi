<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /modify-delivery/modifications/address.
 *
 * Bring requires shipmentNumber, changeAddressFee (number), currencyCode,
 * newAddress and oldAddress. The fee and currency come from
 * {@see ModifyDeliveryApi::changeAddressPrice()}; the old address from
 * {@see ModifyDeliveryApi::currentRecipientAddress()}.
 */
final class ChangeAddressRequest
{
    public readonly float $changeAddressFee;

    public function __construct(
        public readonly string $shipmentNumber,
        public readonly NewRecipientAddress $newAddress,
        public readonly RecipientAddress $oldAddress,
        float|int|string $changeAddressFee,
        public readonly string $currencyCode,
    ) {
        RecipientAddress::requireNonEmpty(self::class, ['shipmentNumber' => $shipmentNumber, 'currencyCode' => $currencyCode]);
        if (is_string($changeAddressFee) && !is_numeric($changeAddressFee)) {
            throw new InvalidArgumentException(sprintf(
                'ChangeAddressRequest: changeAddressFee must be numeric, got "%s".',
                $changeAddressFee,
            ));
        }
        $this->changeAddressFee = (float) $changeAddressFee;
    }

    /** Takes fee and currency from a {@see ModifyDeliveryApi::changeAddressPrice()} reply. */
    public static function withPrice(
        string $shipmentNumber,
        NewRecipientAddress $newAddress,
        RecipientAddress $oldAddress,
        ChangeAddressPriceResponse $price,
    ): self {
        if ($price->amount() === null || $price->currencyCode === null) {
            throw new InvalidArgumentException('ChangeAddressRequest: the price reply has no numeric price and currencyCode.');
        }

        return new self($shipmentNumber, $newAddress, $oldAddress, $price->amount(), $price->currencyCode);
    }

    /**
     * @return array{changeAddressFee: float, currencyCode: string, newAddress: array<string, string>,
     *     oldAddress: array<string, string>, shipmentNumber: string}
     */
    public function toArray(): array
    {
        return [
            'changeAddressFee' => $this->changeAddressFee,
            'currencyCode' => $this->currencyCode,
            'newAddress' => $this->newAddress->toArray(),
            'oldAddress' => $this->oldAddress->toArray(),
            'shipmentNumber' => $this->shipmentNumber,
        ];
    }
}
