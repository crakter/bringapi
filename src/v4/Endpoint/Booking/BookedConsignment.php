<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * One entry of the booking response's consignments[] (ResponseDtoConsignment
 * with its DtoConfirmation flattened in).
 *
 * A consignment Bring rejected has no confirmation but a non-empty
 * {@see $errors}; check {@see isSuccessful()}.
 */
final class BookedConsignment
{
    /**
     * @param string|null                $confirmation           consignment number (confirmation.consignmentNumber)
     * @param string|null                $labelUrl               URL of the label PDF (confirmation.links.labels, else confirmation.labels.link)
     * @param string|null                $pdfUrl                 same as $labelUrl; kept for backward compatibility
     * @param list<string>               $packageNumbers
     * @param array<mixed, mixed>        $raw
     * @param list<BookedPackage>        $packages
     * @param array<string, string>      $productSpecificData    e.g. upsShipmentNumber / upsTrackingNumber
     * @param list<BookingError>         $errors
     */
    public function __construct(
        public readonly ?string $confirmation,
        public readonly ?string $labelUrl,
        /** @deprecated use {@see $labelUrl} or {@see $links}->labels */
        public readonly ?string $pdfUrl,
        public readonly array $packageNumbers,
        public readonly array $raw,
        public readonly ?string $correlationId = null,
        public readonly ?string $returnConsignmentNumber = null,
        public readonly ?BookingLinks $links = null,
        public readonly ?BookingLinks $returnLinks = null,
        public readonly ?BookingLabels $labels = null,
        public readonly ?BookingDateAndTimes $dateAndTimes = null,
        public readonly array $packages = [],
        public readonly array $productSpecificData = [],
        public readonly array $errors = [],
        public readonly ?int $id = null,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $c = ResponseValue::map($a['confirmation'] ?? null) ?? [];

        $packages = [];
        $packageNumbers = [];
        foreach (ResponseValue::listOfMaps($c['packages'] ?? null) as $p) {
            $package = BookedPackage::fromArray($p);
            if ($package !== null) {
                $packages[] = $package;
                $packageNumbers[] = $package->packageNumber;
            }
        }

        $productSpecificData = [];
        foreach (ResponseValue::map($c['productSpecificData'] ?? null) ?? [] as $key => $value) {
            $value = ResponseValue::string($value);
            if (is_string($key) && $value !== null) {
                $productSpecificData[$key] = $value;
            }
        }

        $errors = array_map(
            static fn (array $e): BookingError => BookingError::fromArray($e),
            ResponseValue::listOfMaps($a['errors'] ?? null),
        );

        $links = BookingLinks::fromArray(ResponseValue::map($c['links'] ?? null));
        $labels = BookingLabels::fromArray(ResponseValue::map($c['labels'] ?? null));
        $labelUrl = $links?->labels ?? $labels?->link;

        return new self(
            confirmation: ResponseValue::string($c['consignmentNumber'] ?? null),
            labelUrl: $labelUrl,
            pdfUrl: $labelUrl,
            packageNumbers: $packageNumbers,
            raw: $a,
            correlationId: ResponseValue::string($a['correlationId'] ?? null),
            returnConsignmentNumber: ResponseValue::string($c['returnConsignmentNumber'] ?? null),
            links: $links,
            returnLinks: BookingLinks::fromArray(ResponseValue::map($c['returnLinks'] ?? null)),
            labels: $labels,
            dateAndTimes: BookingDateAndTimes::fromArray(ResponseValue::map($c['dateAndTimes'] ?? null)),
            packages: $packages,
            productSpecificData: $productSpecificData,
            errors: $errors,
            id: ResponseValue::int($c['id'] ?? null),
        );
    }

    /** Alias of {@see $confirmation} under Bring's field name. */
    public function consignmentNumber(): ?string
    {
        return $this->confirmation;
    }

    public function trackingUrl(): ?string
    {
        return $this->links?->tracking;
    }

    public function isSuccessful(): bool
    {
        return $this->errors === [] && $this->confirmation !== null;
    }
}
