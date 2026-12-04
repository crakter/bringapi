<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/postal-codes/{postal-code}/mailbox-delivery-dates
 *
 * Norwegian postal codes only; other countries get
 * INVALID_MAILBOX_DELIVERY_COUNTRY. Unlike the other Postal Code API
 * paths, Bring's spec gives the country code of this one in upper case
 * ("NO"), so it is sent that way.
 *
 * Optional `from_date` (first date, not in the past) and
 * `look_ahead_days` (default 14, max 14). The spec types from_date as
 * "dd-MMM-yyyy", but the API's own INVALID_DATE_FORMAT message asks for
 * an ISO date ("e.g. 2023-03-23"), which is what is sent.
 *
 * @extends AbstractJsonEndpoint<MailboxDeliveryDatesResponse>
 */
final class MailboxDeliveryDatesEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly string $postalCode,
        private readonly ?\DateTimeInterface $fromDate = null,
        private readonly ?int $lookAheadDays = null,
    ) {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return sprintf(
            'https://api.bring.com/address/api/%s/postal-codes/%s/mailbox-delivery-dates',
            $this->country->value,
            rawurlencode($this->postalCode),
        );
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        $q = [];
        if ($this->fromDate !== null) {
            $q['from_date'] = $this->fromDate->format('Y-m-d');
        }
        if ($this->lookAheadDays !== null) {
            $q['look_ahead_days'] = $this->lookAheadDays;
        }

        return $q;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): MailboxDeliveryDatesResponse
    {
        return MailboxDeliveryDatesResponse::fromArray($decoded);
    }
}
