<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\OrderManagement;

/**
 * One article of an order: an entry of OrderSet.orderLineSet[].orderItem[].
 *
 * The typed properties cover the fields of Bring's example; everything else
 * (batches, references, free text, tax, ...) is in $raw.
 */
final class OrderItem
{
    public function __construct(
        public readonly ?string $articleLineId,
        /** @var array<string, string> codeListIdentifier => value, e.g. ['CustomerItemNo' => '1235', 'EAN' => '...'] */
        public readonly array $articleIds,
        /** articleQuantity.value */
        public readonly ?float $quantity,
        /** articleBalanceQuantity.value */
        public readonly ?float $balanceQuantity,
        /** articleMonetaryAmounts.unitPrice.value */
        public readonly ?float $unitPrice,
        /** articleMonetaryAmounts.unitPrice.currencyIdentificationCode */
        public readonly ?string $currencyCode,
        /** First text of the first description entry. */
        public readonly ?string $description,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $ids = [];
        foreach (Json::objectList($a['articleId'] ?? null) as $id) {
            $key = Json::string($id['codeListIdentifier'] ?? null);
            $value = Json::string($id['value'] ?? null);
            if ($key !== null && $value !== null) {
                $ids[$key] = $value;
            }
        }
        $unitPrice = Json::object(Json::object($a['articleMonetaryAmounts'] ?? null)['unitPrice'] ?? null);
        $description = null;
        foreach (Json::objectList($a['description'] ?? null) as $entry) {
            foreach (Json::objectList($entry['text'] ?? null) as $text) {
                $description = Json::string($text['value'] ?? null);
                break 2;
            }
        }

        return new self(
            articleLineId: Json::string($a['articleLineId'] ?? null),
            articleIds: $ids,
            quantity: Json::float(Json::object($a['articleQuantity'] ?? null)['value'] ?? null),
            balanceQuantity: Json::float(Json::object($a['articleBalanceQuantity'] ?? null)['value'] ?? null),
            unitPrice: Json::float($unitPrice['value'] ?? null),
            currencyCode: Json::string($unitPrice['currencyIdentificationCode'] ?? null),
            description: $description,
            raw: $a,
        );
    }
}
