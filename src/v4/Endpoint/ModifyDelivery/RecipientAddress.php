<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * The recipient address currently on the shipment: "oldAddress" of
 * POST /modify-delivery/modifications/address.
 *
 * Bring's schema: addressLine1*, addressLine2, city*, countryCode* (NO|SE|DK),
 * postalCode*. The current values can be fetched with
 * {@see ModifyDeliveryApi::currentRecipientAddress()}.
 */
final class RecipientAddress
{
    /** Countries Bring accepts in countryCode. */
    public const COUNTRIES = ['NO', 'SE', 'DK'];

    public readonly string $countryCode;

    public function __construct(
        public readonly string $addressLine1,
        public readonly string $postalCode,
        public readonly string $city,
        Country|string $countryCode,
        public readonly ?string $addressLine2 = null,
    ) {
        $this->countryCode = self::checkedCountry($countryCode, self::class);
        self::requireNonEmpty(self::class, ['addressLine1' => $addressLine1, 'postalCode' => $postalCode, 'city' => $city]);
    }

    /** @return array{addressLine1: string, addressLine2?: string, city: string, countryCode: string, postalCode: string} */
    public function toArray(): array
    {
        $a = ['addressLine1' => $this->addressLine1];
        if ($this->addressLine2 !== null) {
            $a['addressLine2'] = $this->addressLine2;
        }
        $a['city'] = $this->city;
        $a['countryCode'] = $this->countryCode;
        $a['postalCode'] = $this->postalCode;

        return $a;
    }

    /** @internal */
    public static function checkedCountry(Country|string $countryCode, string $owner): string
    {
        $code = strtoupper($countryCode instanceof Country ? $countryCode->value : $countryCode);
        if (!in_array($code, self::COUNTRIES, true)) {
            throw new InvalidArgumentException(sprintf(
                '%s: countryCode must be one of %s, got "%s".',
                self::shortName($owner),
                implode(', ', self::COUNTRIES),
                $code,
            ));
        }

        return $code;
    }

    /**
     * @internal
     * @param array<string, string> $fields
     */
    public static function requireNonEmpty(string $owner, array $fields): void
    {
        foreach ($fields as $name => $value) {
            if (trim($value) === '') {
                throw new InvalidArgumentException(sprintf('%s: %s must not be empty.', self::shortName($owner), $name));
            }
        }
    }

    private static function shortName(string $class): string
    {
        $pos = strrpos($class, '\\');

        return $pos === false ? $class : substr($class, $pos + 1);
    }
}
