<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Enum\Country;
use Bring\Api\Http\Transport;

/**
 * Address API — https://developer.bring.com/api/postal-code/.
 *
 * Modern replacement for the legacy /shippingguide/api/postalCode endpoint.
 * Supports per-country postal-code lookups, suggestions, and mailbox-delivery
 * date queries (NO/SE/DK/FI/IS/NL/DE/BE/US/FO/GL/SJ — endpoint validates).
 */
final class AddressApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Postal codes matching the filter, paged via
     * {@see PostalCodeListResponse::$navigation}. Without a filter Bring
     * returns every postal code of the country (NO, DK, FI and SJ only).
     */
    public function postalCodes(Country $country, ?PostalCodeFilter $filter = null): PostalCodeListResponse
    {
        return $this->transport->send(new PostalCodesEndpoint($country, $filter));
    }

    public function postalCode(Country $country, string $postalCode): PostalCodeLookupResponse
    {
        return $this->transport->send(new PostalCodeLookupEndpoint($country, $postalCode));
    }

    /**
     * Postal codes matching a postal code or city name prefix.
     *
     * @param string   $query postal code or city name (`q`)
     * @param int|null $limit results per page; Bring's default is 5, max 10
     */
    public function suggestions(Country $country, string $query, ?int $page = null, ?int $limit = null): SuggestionsResponse
    {
        return $this->transport->send(new SuggestionsEndpoint($country, $query, $page, $limit));
    }

    public function mailboxDeliveryDates(Country $country, string $postalCode): MailboxDeliveryDatesResponse
    {
        return $this->transport->send(new MailboxDeliveryDatesEndpoint($country, $postalCode));
    }
}
