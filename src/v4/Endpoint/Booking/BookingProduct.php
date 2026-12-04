<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * consignments[].product of a booking. customerNumber is filled in from
 * the {@see BookingRequest}.
 */
final class BookingProduct
{
    /**
     * @param Product|string          $id                  enum case, or Bring's service code (e.g. "3584", "0342")
     *                                                     for services the enum does not cover
     * @param list<AdditionalService|BookingAdditionalService|string> $additionalServices
     *        enum cases and raw codes are sent as {"id": code}; use {@see BookingAdditionalService}
     *        for services that need extra attributes (cash on delivery, dangerous goods, ...)
     * @param array<string, mixed>    $customsDeclaration  deprecated: product.customsDeclaration is not part of
     *                                                     Bring's schema; use {@see Consignment::$customsInformation}
     * @param string|null             $messageForRecipient Supply Base Logistics, at most 400 characters
     */
    public function __construct(
        public readonly Product|string $id,
        public readonly array $additionalServices = [],
        /** @deprecated use {@see Consignment::$customsInformation} (Bring: BOOK-INPUT-099) */
        public readonly array $customsDeclaration = [],
        public readonly ?WhoPaysInvoice $whoPaysInvoice = null,
        public readonly ?Incoterm $incotermRule = null,
        public readonly ?string $messageForRecipient = null,
    ) {
        if ($id === '') {
            throw new InvalidArgumentException('BookingProduct: id must not be empty.');
        }
        if ($messageForRecipient !== null && mb_strlen($messageForRecipient) > 400) {
            throw new InvalidArgumentException('BookingProduct: messageForRecipient must be at most 400 characters.');
        }
    }

    /**
     * product.id as sent to Bring: the service code for this route.
     *
     * Several products have one code inside Norway and another across a
     * border (BUSINESS_PARCEL is 5000 domestic, 0330 otherwise), so pass the
     * sender's and recipient's countries. {@see Consignment} does. Without
     * them the domestic-Norway code is assumed.
     */
    public function code(?Country $from = null, ?Country $to = null): string
    {
        if (!$this->id instanceof Product) {
            return $this->id;
        }

        return $from !== null && $to !== null
            ? $this->id->codeFor($from, $to)
            : $this->id->bookingProductId();
    }

    /** @return array<string, mixed> */
    public function toArray(?Country $from = null, ?Country $to = null): array
    {
        $a = ['id' => $this->code($from, $to)];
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
        if ($this->whoPaysInvoice !== null) {
            $a['whoPaysInvoice'] = $this->whoPaysInvoice->value;
        }
        if ($this->incotermRule !== null) {
            $a['incotermRule'] = $this->incotermRule->value;
        }
        if ($this->messageForRecipient !== null) {
            $a['messageForRecipient'] = $this->messageForRecipient;
        }

        return $a;
    }
}
