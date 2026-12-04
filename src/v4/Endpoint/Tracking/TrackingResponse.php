<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

use Bring\Api\Exception\BringApiError;

final class TrackingResponse
{
    /**
     * @param list<TrackedConsignment> $consignments
     * @param array<mixed, mixed>      $raw
     */
    public function __construct(
        public readonly array $consignments,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $items = $decoded['consignmentSet'] ?? $decoded['consignments'] ?? [];
        $consignments = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (is_array($item)) {
                    $consignments[] = TrackedConsignment::fromArray($item);
                }
            }
        }

        return new self($consignments, $decoded);
    }

    /** The `apiVersion` Bring answered with, e.g. "2". */
    public function apiVersion(): ?string
    {
        $version = $this->raw['apiVersion'] ?? null;

        return is_scalar($version) && (string) $version !== '' ? (string) $version : null;
    }

    /**
     * Errors Bring returned in place of consignments, e.g. code "404"
     * "No shipments found". Empty when every entry is a consignment.
     *
     * @return list<BringApiError>
     */
    public function errors(): array
    {
        $errors = [];
        foreach ($this->consignments as $consignment) {
            if ($consignment->error !== null) {
                $errors[] = $consignment->error;
            }
        }

        return $errors;
    }

    public function hasErrors(): bool
    {
        return $this->errors() !== [];
    }

    /** True when the response holds entries and every one of them is an error. */
    public function isErrorOnly(): bool
    {
        if ($this->consignments === []) {
            return false;
        }
        foreach ($this->consignments as $consignment) {
            if (!$consignment->isError()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Convenience: most recent event on the first package of the first
     * consignment that is not an error.
     */
    public function latestEvent(): ?TrackedEvent
    {
        foreach ($this->consignments as $consignment) {
            if (!$consignment->isError()) {
                return $consignment->packages[0]->events[0] ?? null;
            }
        }

        return null;
    }
}
