<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * One item line of customsInformation.customsDeclarations
 * (the "customsDeclaration" schema of the Booking API).
 */
final class CustomsDeclaration
{
    /**
     * @param int|float   $amount               total value of the declared item
     * @param string      $currency             ISO 4217, e.g. "NOK"
     * @param string|null $customsArticleNumber HS code, 6–10 characters
     * @param string|null $countryCodeOrigin    ISO 3166-1 alpha-2 country of origin
     * @param int|float|null $grossWeight       kg, including packaging
     * @param int|float|null $netWeight         kg, excluding packaging
     * @param array{articleNumber?: string, orderNumber?: string}|null                  $salesOrder
     * @param array{merchant?: string, nonStandard?: string, standard?: string}|null $productIdentifiers
     *        product identifiers (M-PID, NS-PID, S-PID such as EAN/GTIN); used for 0330, 0340 and 3639 from Norway to the EU
     */
    public function __construct(
        public readonly string $goodsDescription,
        public readonly int|float $amount,
        public readonly string $currency,
        public readonly ?string $customsArticleNumber = null,
        public readonly ?string $countryCodeOrigin = null,
        public readonly int|float|null $grossWeight = null,
        public readonly int|float|null $netWeight = null,
        public readonly ?int $numberOfPieces = null,
        public readonly ?array $salesOrder = null,
        public readonly ?array $productIdentifiers = null,
    ) {
        if (trim($goodsDescription) === '') {
            throw new InvalidArgumentException('CustomsDeclaration: goodsDescription must not be empty.');
        }
        if (trim($currency) === '') {
            throw new InvalidArgumentException('CustomsDeclaration: currency must not be empty.');
        }
        if ($customsArticleNumber !== null && (strlen($customsArticleNumber) < 6 || strlen($customsArticleNumber) > 10)) {
            throw new InvalidArgumentException('CustomsDeclaration: customsArticleNumber must be 6 to 10 characters.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'goodsDescription' => $this->goodsDescription,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'customsArticleNumber' => $this->customsArticleNumber,
            'countryCodeOrigin' => $this->countryCodeOrigin,
            'grossWeight' => $this->grossWeight,
            'netWeight' => $this->netWeight,
            'numberOfPieces' => $this->numberOfPieces,
            'salesOrder' => $this->salesOrder,
            'productIdentifiers' => $this->productIdentifiers,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
