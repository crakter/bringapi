<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Reply of GET /modify-delivery/modifications/customer/{customerNumber}:
 * {"request": [...], "selectCustomer": "CUSTOMER_NUMBER", "userCustomers": []}.
 */
final class ModificationsHistoryResponse
{
    public function __construct(
        /** @var list<ModificationHistoryEntry> */
        public readonly array $entries,
        public readonly ?string $selectCustomer,
        /** @var list<mixed> */
        public readonly array $userCustomers,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $entries = [];
        foreach (Json::object($decoded['request'] ?? null) ?? [] as $entry) {
            if (is_array($entry)) {
                $entries[] = ModificationHistoryEntry::fromArray($entry);
            }
        }
        $customers = Json::object($decoded['userCustomers'] ?? null) ?? [];

        return new self(
            entries: $entries,
            selectCustomer: Json::string($decoded['selectCustomer'] ?? null),
            userCustomers: array_values($customers),
            raw: $decoded,
        );
    }
}
