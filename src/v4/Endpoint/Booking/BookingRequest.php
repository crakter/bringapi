<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Dto\Address;
use Bring\Api\Dto\Package;
use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Bring Booking API request body: exactly one consignment per POST.
 *
 * Bring books each shipment individually and answers BOOK-INPUT-005
 * "Multiple consignments in one booking is not supported" otherwise, so
 * the constructor rejects more than one consignment; send one request per
 * consignment instead.
 */
final class BookingRequest
{
    /**
     * @param string                  $schemaVersion  ignored and no longer sent: Bring's booking schema has no
     *                                                schemaVersion field. Pass any value, or use {@see create()}.
     * @param string                  $customerNumber Mybring customer number, e.g. "PARCELS_NORWAY-10001123123"
     * @param list<Consignment>       $consignments   exactly one (Bring rejects more)
     * @param bool                    $testIndicator  sends the X-Bring-Test-Indicator header (never the deprecated body field)
     * @param LabelGeneration|null    $labelGeneration options.label.generation; null leaves Bring's default (DEFAULT)
     */
    public function __construct(
        /** @deprecated not part of Bring's Booking API; never sent */
        public readonly string $schemaVersion,
        public readonly string $customerNumber,
        public readonly array $consignments,
        public readonly bool $testIndicator = false,
        public readonly ?LabelGeneration $labelGeneration = null,
    ) {
        if ($consignments === []) {
            throw new InvalidArgumentException('BookingRequest: at least one consignment is required.');
        }
        if (count($consignments) > 1) {
            throw new InvalidArgumentException(
                'BookingRequest: Bring books one consignment per request (BOOK-INPUT-005); send one BookingRequest per consignment.',
            );
        }
        if ($customerNumber === '') {
            throw new InvalidArgumentException('BookingRequest: customerNumber must not be empty.');
        }
        if (mb_strlen($customerNumber) > 35) {
            throw new InvalidArgumentException('BookingRequest: customerNumber must be at most 35 characters.');
        }
    }

    /**
     * Book one consignment.
     *
     * @param string $customerNumber Mybring customer number, sent as consignments[].product.customerNumber
     */
    public static function create(
        string $customerNumber,
        Consignment $consignment,
        bool $testIndicator = false,
        ?LabelGeneration $labelGeneration = null,
    ): self {
        return new self('', $customerNumber, [$consignment], $testIndicator, $labelGeneration);
    }

    public function asTest(): self
    {
        return new self($this->schemaVersion, $this->customerNumber, $this->consignments, true, $this->labelGeneration);
    }

    /**
     * Convenience for the most common single-consignment booking.
     *
     * @param Product|string          $product enum case or Bring's raw service code
     * @param list<Package>           $packages
     * @param list<AdditionalService|BookingAdditionalService|string> $additional
     * @param \DateTimeInterface|null $shippingDateTime when the goods are ready; defaults to now
     */
    public static function single(
        string $schemaVersion,
        string $customerNumber,
        Product|string $product,
        Address $sender,
        Address $recipient,
        array $packages,
        array $additional = [],
        bool $testIndicator = false,
        ?\DateTimeInterface $shippingDateTime = null,
    ): self {
        $consignment = new Consignment(
            product: new BookingProduct($product, $additional),
            sender: $sender,
            recipient: $recipient,
            packages: $packages,
            shippingDateTime: $shippingDateTime,
        );

        return new self($schemaVersion, $customerNumber, [$consignment], $testIndicator);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        // Bring's Booking API expects customerNumber inside each
        // consignment's product object — not at the request root. Posting
        // it at the root produces a per-consignment BOOK-INPUT-019
        // ("Customer number must be provided") even though the SDK
        // constructor enforces a non-empty value, because Bring reads it
        // from the product slot and finds nothing there.
        //
        // We model customerNumber once on the request (it's per-request in
        // practice) and inject it into each consignment's product at
        // serialization time, so the public SDK shape stays unchanged.
        $customerNumber = $this->customerNumber;
        $consignments = array_map(
            static function (Consignment $c) use ($customerNumber): array {
                $arr = $c->toArray();
                $arr['product']['customerNumber'] = $customerNumber;

                return $arr;
            },
            $this->consignments,
        );

        // testIndicator is deliberately not serialised: Bring stopped
        // honouring it in the payload (API update 12 Oct 2026, error
        // BOOK-INPUT-030) — BookEndpoint sends X-Bring-Test-Indicator instead.
        $body = ['consignments' => $consignments];
        if ($this->labelGeneration !== null) {
            $body['options'] = ['label' => ['generation' => $this->labelGeneration->value]];
        }

        return $body;
    }
}
