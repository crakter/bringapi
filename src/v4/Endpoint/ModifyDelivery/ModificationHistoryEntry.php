<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * One entry of the modifications history ("request" array).
 *
 * oldValue/newValue depend on the request type (e.g. {"codAmount",
 * "modifyRequestType"} for MODIFY_COD, the address fields for
 * CHANGE_ADDRESS) and are null for STOP_DELIVERY; they are kept verbatim.
 */
final class ModificationHistoryEntry
{
    public function __construct(
        public readonly ?string $shipmentNumber,
        public readonly ?string $packageNumber,
        /** MODIFY_COD, STOP_DELIVERY, CHANGE_ADDRESS, UPDATE_CONTACT_DETAILS, ... */
        public readonly ?string $requestType,
        public readonly ?string $createdTime,
        public readonly ?string $recipientName,
        public readonly ?string $senderCustomerNumber,
        /** The Mybring user who performed the modification. */
        public readonly ?string $userName,
        /** @var array<mixed, mixed>|null */
        public readonly ?array $oldValue,
        /** @var array<mixed, mixed>|null */
        public readonly ?array $newValue,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            shipmentNumber: Json::string($a['shipmentNumber'] ?? null),
            packageNumber: Json::string($a['packageNumber'] ?? null),
            requestType: Json::string($a['requestType'] ?? null),
            createdTime: Json::string($a['createdTime'] ?? null),
            recipientName: Json::string($a['recipientName'] ?? null),
            senderCustomerNumber: Json::string($a['senderCustomerNumber'] ?? null),
            userName: Json::string($a['userName'] ?? null),
            oldValue: Json::object($a['oldValue'] ?? null),
            newValue: Json::object($a['newValue'] ?? null),
            raw: $a,
        );
    }
}
