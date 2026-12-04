<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Acknowledgement of a Modify Delivery order (stop, change address, change
 * cash on delivery, update contact details).
 *
 * Bring answers {"code":"201","message":"Successfully submitted …","title":"CREATED"}.
 * The published schema names the title field "status" instead, so both are
 * read. Rejections (400/403/404/412 with {code, message, title, phErrorCode})
 * never reach this class: the transport throws a BringApiException carrying
 * Bring's code and message. 412 means "Shipment is no longer eligible for
 * modification".
 */
final class ModifyDeliveryResponse
{
    public function __construct(
        /** Bring's title, e.g. "CREATED"; empty when Bring sent none. */
        public readonly string $status,
        /** @deprecated Bring never returns a modification id; always null. Will be removed in 5.0. */
        public readonly ?string $modificationId,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /** Bring's code, e.g. "201". */
        public readonly ?string $code = null,
        /** Bring's human readable message. */
        public readonly ?string $message = null,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(
            status: Json::string($decoded['title'] ?? $decoded['status'] ?? null) ?? '',
            modificationId: null,
            raw: $decoded,
            code: Json::string($decoded['code'] ?? null),
            message: Json::string($decoded['message'] ?? null),
        );
    }

    /** True when Bring acknowledged the order as created (code 201 / title CREATED). */
    public function isCreated(): bool
    {
        return $this->code === '201' || $this->status === 'CREATED';
    }
}
