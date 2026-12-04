<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\OrderManagement;

/**
 * Reply of GET /api/v1/omorder/{custno}/{ordno}.
 *
 * Bring wraps the order in {"OrderSet": {"order": {"orderId", "orderStatus",
 * ...}, "orderLineSet": [{"orderItem": [...], "orderLine": [...]}],
 * "dateAndTimes": [...], "party": [...], ...}, "ResponsePropertiescgaran":
 * {...}}. ("ResponsePropertiescgaran" is the key Bring's docs use; the
 * conventional "responsePropertiesType" is read as well.)
 */
final class OrderResponse
{
    public function __construct(
        /** OrderSet.order.orderId */
        public readonly ?string $orderNumber,
        /** OrderSet.order.orderStatus, e.g. "Received" */
        public readonly ?string $status,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /** @var list<OrderItem> every OrderSet.orderLineSet[].orderItem[] entry */
        public readonly array $items = [],
        /** @var list<OrderDateTime> OrderSet.dateAndTimes (falls back to OrderSet.order.dateAndTimes) */
        public readonly array $dateAndTimes = [],
        /** @var list<array<mixed, mixed>> OrderSet.orderLineSet verbatim */
        public readonly array $orderLineSets = [],
        /** @var list<array<mixed, mixed>> OrderSet.party verbatim (SUPPLIER, ORDERING_PARTY, ...) */
        public readonly array $parties = [],
        /** OrderSet.updateIndicator, e.g. "ORIGINAL" */
        public readonly ?string $updateIndicator = null,
        /** errorType.errorCodeType of the response properties, e.g. "OM_INPUT_010" */
        public readonly ?string $errorCode = null,
        /** errorType.description of the response properties */
        public readonly ?string $errorDescription = null,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $set = Json::object($decoded['OrderSet'] ?? null);
        $order = Json::object($set['order'] ?? null);
        $lineSets = Json::objectList($set['orderLineSet'] ?? null);

        $items = [];
        foreach ($lineSets as $lineSet) {
            foreach (Json::objectList($lineSet['orderItem'] ?? null) as $item) {
                $items[] = OrderItem::fromArray($item);
            }
        }

        $dates = Json::objectList($set['dateAndTimes'] ?? null);
        if ($dates === []) {
            $dates = Json::objectList($order['dateAndTimes'] ?? null);
        }

        $properties = Json::object($decoded['ResponsePropertiescgaran'] ?? $decoded['responsePropertiesType'] ?? null);
        $error = Json::object($properties['errorType'] ?? null);

        return new self(
            orderNumber: Json::string($order['orderId'] ?? null),
            status: Json::string($order['orderStatus'] ?? null),
            raw: $decoded,
            items: $items,
            dateAndTimes: array_map(OrderDateTime::fromArray(...), $dates),
            orderLineSets: $lineSets,
            parties: Json::objectList($set['party'] ?? null),
            updateIndicator: Json::string($set['updateIndicator'] ?? null),
            errorCode: Json::string($error['errorCodeType'] ?? null),
            errorDescription: Json::string($error['description'] ?? null),
        );
    }

    /** First OrderSet.dateAndTimes entry of the given subClass, e.g. DELIVERY_DATE_REQUESTED. */
    public function dateAndTime(string $subClass): ?OrderDateTime
    {
        foreach ($this->dateAndTimes as $entry) {
            if ($entry->subClass === $subClass) {
                return $entry;
            }
        }

        return null;
    }
}
