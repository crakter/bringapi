<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Dto\Contact;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /modify-delivery/modifications/contactDetails:
 * {"consignmentNumber", "email", "phoneNumber"}.
 *
 * Bring's rules: give an email, a phone number or both (the request cannot
 * be empty); a field left out keeps its current value; phone numbers carry
 * the country prefix of the recipient's country (e.g. +47 for Norway).
 * Free of charge and may be used more than once per shipment.
 */
final class UpdateContactRequest
{
    public function __construct(
        public readonly string $consignmentNumber,
        public readonly ?string $email = null,
        public readonly ?string $phoneNumber = null,
    ) {
        if (trim($consignmentNumber) === '') {
            throw new InvalidArgumentException('UpdateContactRequest: consignmentNumber must not be empty.');
        }
        if (($email === null || trim($email) === '') && ($phoneNumber === null || trim($phoneNumber) === '')) {
            throw new InvalidArgumentException('UpdateContactRequest: give an email, a phoneNumber or both.');
        }
        if ($phoneNumber !== null && trim($phoneNumber) !== '' && !str_starts_with(trim($phoneNumber), '+')) {
            throw new InvalidArgumentException(sprintf(
                'UpdateContactRequest: phoneNumber must start with the country prefix (e.g. +47), got "%s".',
                $phoneNumber,
            ));
        }
    }

    /** Uses the contact's email and phoneNumber (falling back to mobileNumber). */
    public static function fromContact(string $consignmentNumber, Contact $contact): self
    {
        return new self($consignmentNumber, $contact->email, $contact->phoneNumber ?? $contact->mobileNumber);
    }

    /** @return array{consignmentNumber: string, email?: string, phoneNumber?: string} */
    public function toArray(): array
    {
        $a = ['consignmentNumber' => $this->consignmentNumber];
        if ($this->email !== null && trim($this->email) !== '') {
            $a['email'] = $this->email;
        }
        if ($this->phoneNumber !== null && trim($this->phoneNumber) !== '') {
            $a['phoneNumber'] = $this->phoneNumber;
        }

        return $a;
    }
}
