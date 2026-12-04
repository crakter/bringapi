<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Dto\Address;
use Bring\Api\Dto\Package;

final class Consignment
{
    /**
     * When the consignment is ready to be transported. Bring requires it
     * (BOOK-INPUT-012 "Shipping date and time must be provided"); when the
     * constructor gets null it is set to the moment of construction.
     */
    public readonly \DateTimeInterface $shippingDateTime;

    /**
     * @param list<Package>           $packages
     * @param \DateTimeInterface|null $shippingDateTime defaults to now
     * @param Address|null            $importer         parties.importer, see customs information
     * @param Address|null            $exporter         parties.exporter, see customs information
     */
    public function __construct(
        public readonly BookingProduct $product,
        public readonly Address $sender,
        public readonly Address $recipient,
        public readonly array $packages,
        public readonly ?string $correlationId = null,
        ?\DateTimeInterface $shippingDateTime = null,
        public readonly ?CustomsInformation $customsInformation = null,
        public readonly ?Address $importer = null,
        public readonly ?Address $exporter = null,
    ) {
        $this->shippingDateTime = $shippingDateTime ?? new \DateTimeImmutable();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $a = [
            'shippingDateTime' => $this->shippingDateTime->format(\DateTimeInterface::ATOM),
            'product' => $this->product->toArray(),
            'parties' => [
                'sender' => $this->sender->toArray(),
                'recipient' => $this->recipient->toArray(),
            ],
            'packages' => array_map(static fn (Package $p): array => $p->toArray(), $this->packages),
        ];
        if ($this->importer !== null) {
            $a['parties']['importer'] = $this->importer->toArray();
        }
        if ($this->exporter !== null) {
            $a['parties']['exporter'] = $this->exporter->toArray();
        }
        if ($this->correlationId !== null) {
            $a['correlationId'] = $this->correlationId;
        }
        if ($this->customsInformation !== null) {
            $a['customsInformation'] = $this->customsInformation->toArray();
        }

        return $a;
    }
}
