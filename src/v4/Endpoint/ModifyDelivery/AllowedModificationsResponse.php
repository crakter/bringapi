<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Reply of GET /modify-delivery/allowed-modification.
 *
 * Bring's example: {"allowedModifications": ["MODIFY_COD", "CHANGE_ADDRESS"],
 * "failureCauses": {"STOP_DELIVERY": ["PRODUCT_NOT_VALID_FOR_REQUEST"]},
 * "userLang": "en"}. Modification names are Bring's request types:
 * MODIFY_COD, STOP_DELIVERY, CHANGE_ADDRESS, UPDATE_CONTACT_DETAILS.
 */
final class AllowedModificationsResponse
{
    public const MODIFY_COD = 'MODIFY_COD';
    public const STOP_DELIVERY = 'STOP_DELIVERY';
    public const CHANGE_ADDRESS = 'CHANGE_ADDRESS';
    public const UPDATE_CONTACT_DETAILS = 'UPDATE_CONTACT_DETAILS';

    public function __construct(
        /** @var list<string> */
        public readonly array $allowedModifications,
        /** @var array<string, list<string>> modification => reasons it is not allowed */
        public readonly array $failureCauses,
        public readonly ?string $userLang,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $causes = [];
        $rawCauses = Json::object($decoded['failureCauses'] ?? null) ?? [];
        foreach ($rawCauses as $modification => $reasons) {
            $single = Json::string($reasons);
            $causes[(string) $modification] = is_array($reasons) ? Json::stringList($reasons) : ($single === null ? [] : [$single]);
        }

        return new self(
            allowedModifications: Json::stringList($decoded['allowedModifications'] ?? null),
            failureCauses: $causes,
            userLang: Json::string($decoded['userLang'] ?? null),
            raw: $decoded,
        );
    }

    public function isAllowed(string $modification): bool
    {
        return in_array($modification, $this->allowedModifications, true);
    }

    /** @return list<string> Bring's reasons why $modification is not allowed (empty if none given). */
    public function failureCausesFor(string $modification): array
    {
        return $this->failureCauses[$modification] ?? [];
    }
}
