<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * "pickupAddress" of a pickup order (PickupAddressDto). Street, postal
 * code, city, e-mail and phone number are required by Bring.
 */
final class PickupAddress
{
    public function __construct(
        public readonly string $street,
        public readonly string $postalCode,
        public readonly string $city,
        public readonly string $email,
        public readonly string $phoneNumber,
        public readonly ?string $contactName = null,
        /** Generic message to the driver. */
        public readonly ?string $message = null,
        /** Delivery instruction to the driver. */
        public readonly ?string $deliveryInstruction = null,
    ) {
        foreach (['street' => $street, 'postalCode' => $postalCode, 'city' => $city, 'email' => $email, 'phoneNumber' => $phoneNumber] as $field => $value) {
            if (trim($value) === '') {
                throw new InvalidArgumentException(sprintf('PickupAddress: %s must not be empty.', $field));
            }
        }
        if (mb_strlen($email) > 60) {
            throw new InvalidArgumentException('PickupAddress: email must be at most 60 characters.');
        }
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return array_filter([
            'street' => $this->street,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'email' => $this->email,
            'phoneNumber' => $this->phoneNumber,
            'contactName' => $this->contactName,
            'message' => $this->message,
            'deliveryInstruction' => $this->deliveryInstruction,
        ], static fn (?string $v): bool => $v !== null);
    }
}
