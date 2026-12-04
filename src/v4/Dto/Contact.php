<?php

declare(strict_types=1);

namespace Bring\Api\Dto;

/**
 * A party's contact (the Booking API's "contact" schema: name, email,
 * phoneNumber).
 */
final class Contact
{
    /**
     * @param string|null $email       at most 60 characters in the Booking API; a booking
     *                                 confirmation is e-mailed to it
     * @param string|null $phoneNumber mandatory for the sender of all outgoing services
     *                                 except Home mailbox Parcel and returns
     * @param string|null $mobileNumber deprecated: Bring's contact has no mobileNumber field. It is
     *                                 sent as phoneNumber when $phoneNumber is null, otherwise dropped.
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $email = null,
        public readonly ?string $phoneNumber = null,
        /** @deprecated use {@see $phoneNumber} */
        public readonly ?string $mobileNumber = null,
    ) {
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'email' => $this->email,
            'phoneNumber' => $this->phoneNumber ?? $this->mobileNumber,
        ], static fn (?string $v): bool => $v !== null);
    }
}
