<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\OrderManagement;

use Bring\Api\Http\Transport;

/**
 * Order Management API (REST endpoints) — https://developer.bring.com/api/order-management/.
 *
 * REST base URL: https://api.bring.com/po/. The SOAP operations (Get Purchase
 * Order, Create Packaging List, Create Transport Order at
 * https://api.bring.com/po/api/ws) are intentionally out of scope; use one of
 * the dedicated PHP SOAP wrappers if you need them.
 */
final class OrderManagementApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    public function getOrder(string $customerNumber, string $orderNumber): OrderResponse
    {
        return $this->transport->send(new GetOrderEndpoint($customerNumber, $orderNumber));
    }

    /**
     * POST /api/v1/packaginglist.
     *
     * The payload is sent as given. Bring's docs disagree on its shape: the
     * schema uses camelCase objects (customerNo, packingList {consignmentId,
     * packageId, packingList[]}, purchaseOrderNo, requestPropertiesType
     * {dateAndTimesType, locale, schemaVersion}) while the request example
     * wraps PascalCase arrays in "CreatePackagingListRequest". Check with
     * Bring which one your account expects.
     *
     * A rejected list may come back with HTTP 200 and statusType "FAILED":
     * check {@see PackagingListResponse::$accepted}.
     *
     * @param array<string, mixed> $payload
     */
    public function sendPackagingList(array $payload): PackagingListResponse
    {
        return $this->transport->send(new PackagingListEndpoint($payload));
    }
}
