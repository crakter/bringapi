<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

use Bring\Api\Exception\BringApiError;

/**
 * One entry of the Tracking API's `consignmentSet`. Bring reports errors
 * in the same list, as `{"error": {"code", "message", "system"}}`
 * entries; those have no packages and carry the error in {@see $error}.
 */
final class TrackedConsignment
{
    public function __construct(
        public readonly string $consignmentId,
        /** @var list<TrackedPackage> */
        public readonly array $packages,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /**
         * The error Bring put in place of the consignment, e.g. code
         * "404" / "No shipments found"; `type` holds Bring's `system`.
         */
        public readonly ?BringApiError $error = null,
    ) {
    }

    public function isError(): bool
    {
        return $this->error !== null;
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $packages = [];
        $set = $a['packageSet'] ?? $a['packages'] ?? [];
        if (is_array($set)) {
            foreach ($set as $p) {
                if (is_array($p)) {
                    $packages[] = TrackedPackage::fromArray($p);
                }
            }
        }

        return new self(
            consignmentId: (string) ($a['consignmentId'] ?? ''),
            packages: $packages,
            raw: $a,
            error: is_array($a['error'] ?? null) ? self::parseError($a['error']) : null,
        );
    }

    /** @param array<mixed, mixed> $e */
    private static function parseError(array $e): BringApiError
    {
        $system = $e['system'] ?? null;

        return new BringApiError(
            is_scalar($e['code'] ?? null) ? (string) $e['code'] : '',
            is_scalar($e['message'] ?? null) ? (string) $e['message'] : '',
            is_scalar($system) && $system !== '' ? (string) $system : null,
        );
    }
}
