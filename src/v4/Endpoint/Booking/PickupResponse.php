<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Endpoint\Pickup\PickupOrderResponse;

/**
 * @deprecated since 4.x, use {@see PickupOrderResponse} via
 *             {@see \Bring\Api\Endpoint\Pickup\PickupApi::create()}
 */
final class PickupResponse
{
    /**
     * @param string|null         $confirmationNumber pickupConfirmation.packageNumber
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly ?string $confirmationNumber,
        public readonly array $raw,
        public readonly ?PickupOrderResponse $order = null,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $order = PickupOrderResponse::fromArray($decoded);

        return new self($order->packageNumber, $decoded, $order);
    }
}
