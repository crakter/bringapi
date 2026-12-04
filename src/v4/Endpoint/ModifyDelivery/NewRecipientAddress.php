<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Enum\Country;

/**
 * The address the shipment should go to instead: "newAddress" of
 * POST /modify-delivery/modifications/address.
 *
 * Bring's schema: addressLine1*, addressLine2, city*, countryCode* (NO|SE|DK),
 * postalCode*, emailAddress, phoneNumber. Bring's request example says to
 * send a single space in emailAddress and phoneNumber when they do not
 * change, so a null value is sent as " ".
 */
final class NewRecipientAddress
{
    /** Bring's "no change" marker for emailAddress / phoneNumber. */
    public const UNCHANGED = ' ';

    public readonly string $countryCode;

    public function __construct(
        public readonly string $addressLine1,
        public readonly string $postalCode,
        public readonly string $city,
        Country|string $countryCode,
        public readonly ?string $addressLine2 = null,
        public readonly ?string $emailAddress = null,
        public readonly ?string $phoneNumber = null,
    ) {
        $this->countryCode = RecipientAddress::checkedCountry($countryCode, self::class);
        RecipientAddress::requireNonEmpty(self::class, ['addressLine1' => $addressLine1, 'postalCode' => $postalCode, 'city' => $city]);
    }

    /**
     * @return array{addressLine1: string, addressLine2?: string, city: string, countryCode: string,
     *     emailAddress: string, phoneNumber: string, postalCode: string}
     */
    public function toArray(): array
    {
        $a = ['addressLine1' => $this->addressLine1];
        if ($this->addressLine2 !== null) {
            $a['addressLine2'] = $this->addressLine2;
        }
        $a['city'] = $this->city;
        $a['countryCode'] = $this->countryCode;
        $a['emailAddress'] = $this->emailAddress ?? self::UNCHANGED;
        $a['phoneNumber'] = $this->phoneNumber ?? self::UNCHANGED;
        $a['postalCode'] = $this->postalCode;

        return $a;
    }
}
