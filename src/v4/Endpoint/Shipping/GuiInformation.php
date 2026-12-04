<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * Texts and logos for showing a service to a customer (`GuiInformationType`),
 * in the request's language where Bring has a translation. Returned with
 * withGuiInformation.
 */
final class GuiInformation
{
    /** @param array<mixed, mixed> $raw */
    public function __construct(
        public readonly ?string $displayName,
        public readonly ?string $productName,
        public readonly ?string $shortName,
        public readonly ?string $descriptionText,
        public readonly ?string $helpText,
        public readonly ?string $mainDisplayCategory,
        public readonly ?string $subDisplayCategory,
        public readonly ?string $deliveryType,
        public readonly ?string $maxWeightInKgs,
        public readonly ?bool $trackable,
        public readonly ?string $logo,
        public readonly ?string $logoUrl,
        public readonly ?string $productUrl,
        public readonly ?string $closestPickupPoint,
        public readonly ?string $environmentalLogoUrl,
        public readonly ?string $environmentalTagUrl,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            displayName: Field::string($a['displayName'] ?? null),
            productName: Field::string($a['productName'] ?? null),
            shortName: Field::string($a['shortName'] ?? null),
            descriptionText: Field::string($a['descriptionText'] ?? null),
            helpText: Field::string($a['helpText'] ?? null),
            mainDisplayCategory: Field::string($a['mainDisplayCategory'] ?? null),
            subDisplayCategory: Field::string($a['subDisplayCategory'] ?? null),
            deliveryType: Field::string($a['deliveryType'] ?? null),
            maxWeightInKgs: Field::string($a['maxWeightInKgs'] ?? null),
            trackable: Field::bool($a['trackable'] ?? null),
            logo: Field::string($a['logo'] ?? null),
            logoUrl: Field::string($a['logoUrl'] ?? null),
            productUrl: Field::string($a['productURL'] ?? null),
            closestPickupPoint: Field::string($a['closestPickupPoint'] ?? null),
            environmentalLogoUrl: Field::string($a['environmentalLogoUrl'] ?? null),
            environmentalTagUrl: Field::string($a['environmentalTagUrl'] ?? null),
            raw: $a,
        );
    }

    public static function fromMixed(mixed $a): ?self
    {
        return \is_array($a) ? self::fromArray($a) : null;
    }
}
