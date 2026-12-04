<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Enum\AdditionalService;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * One entry of product.additionalServices with the extra attributes some
 * value-added services need, e.g. cash on delivery (accountNumber, amount,
 * currencyCode, ...), dangerous goods (unNumber, packingGroup, ...) or
 * limited quantities (limitedQuantitiesGrossWeight). See
 * https://developer.bring.com/api/services/#value-added-services-vas for
 * the attributes each service takes.
 *
 * <code>
 * new BookingAdditionalService('1245', ['unNumber' => '3295', 'packingGroup' => 'III']);
 * BookingAdditionalService::cashOnDelivery('1000', '12345678903', 1000, 'NOK', codMessage: 'KID', codMessageType: 'kid');
 * </code>
 */
final class BookingAdditionalService
{
    /**
     * @param AdditionalService|string $id     enum case (its value is sent) or Bring's raw service code
     * @param array<string, mixed>     $fields extra attributes sent next to "id"
     */
    public function __construct(
        public readonly AdditionalService|string $id,
        public readonly array $fields = [],
    ) {
        if ($this->code() === '') {
            throw new InvalidArgumentException('BookingAdditionalService: id must not be empty.');
        }
        if (array_key_exists('id', $fields)) {
            throw new InvalidArgumentException('BookingAdditionalService: pass the service code as $id, not in $fields.');
        }
    }

    /**
     * Cash on delivery ("1000" for Pickup parcel 5800, "0051" for the
     * cross-border services).
     *
     * @param int|float   $amount         at most two decimals
     * @param string|null $accountType    "bankgiro" or "plusgiro"; mandatory when currencyCode is SEK
     * @param string|null $codMessage     payment reference shown to your bank
     * @param string|null $codMessageType "kid" or "text"
     */
    public static function cashOnDelivery(
        AdditionalService|string $id,
        string $accountNumber,
        int|float $amount,
        string $currencyCode,
        ?string $accountType = null,
        ?string $codMessage = null,
        ?string $codMessageType = null,
    ): self {
        if ($accountNumber === '' || $currencyCode === '') {
            throw new InvalidArgumentException('Cash on delivery needs accountNumber, amount and currencyCode (BOOK-INPUT-037).');
        }
        $fields = [
            'accountNumber' => $accountNumber,
            'accountType' => $accountType,
            'amount' => $amount,
            'currencyCode' => $currencyCode,
        ];
        if ($codMessage !== null) {
            $fields['codMessage'] = ['value' => $codMessage, 'type' => $codMessageType ?? 'text'];
        }

        return new self($id, $fields);
    }

    /** The service code sent as "id". */
    public function code(): string
    {
        return $this->id instanceof AdditionalService ? $this->id->value : $this->id;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['id' => $this->code()] + $this->fields;
    }
}
