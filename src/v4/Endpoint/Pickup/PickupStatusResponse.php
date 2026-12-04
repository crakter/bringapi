<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\Booking\ResponseValue;

/**
 * Response of PUT /pickup/api/modify/{shipmentnumber} and
 * DELETE /pickup/api/cancel/{shipmentnumber} (ResponseDto):
 * {"status": "ACCEPTED"} on success. Failures ({"status": "FAILED",
 * "error": {"message"}}) come with a 4xx/5xx status and are raised as
 * {@see \Bring\Api\Exception\BringApiException} by the transport.
 */
final class PickupStatusResponse
{
    /** @param array<mixed, mixed> $raw */
    public function __construct(
        public readonly ?string $status,
        public readonly ?string $errorMessage,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $error = ResponseValue::map($decoded['error'] ?? null);

        return new self(
            status: ResponseValue::string($decoded['status'] ?? null),
            errorMessage: $error !== null ? ResponseValue::string($error['message'] ?? null) : null,
            raw: $decoded,
        );
    }

    public function isAccepted(): bool
    {
        return $this->status === 'ACCEPTED';
    }
}
