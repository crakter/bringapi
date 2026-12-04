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

    /**
     * Addresses matching a structured query (Address API).
     *
     * @param int|null $limit results per page; Bring's default and max: 10
     */
    public function addresses(Country $country, AddressQuery $query, ?int $page = null, ?int $limit = null): AddressListResponse
    {
        return $this->transport->send(new AddressesEndpoint($country, $query, $page, $limit));
    }

    /**
     * Address suggestions for a single free-text input (street address
     * with house number and letter, place or PO box), prefix based.
     *
     * @param string   $query e.g. "kolåsveien 9", "storgata, son" or "postboks 506"
     * @param int|null $limit results per page; Bring's default and max: 10
     */
    public function addressSuggestions(Country $country, string $query, ?int $page = null, ?int $limit = null): AddressListResponse
    {
        return $this->transport->send(new AddressSuggestionsEndpoint($country, $query, $page, $limit));
    }

    /** One address by its address_id (HTTP 404 when unknown). */
    public function addressById(Country $country, string $addressId): AddressDetails
    {
        return $this->transport->send(new AddressByIdEndpoint($country, $addressId));
    }

    /**
     * Validate an address. Pass a structured {@see AddressQuery} (its
     * postal code is required here) or a one-line address with a comma
     * between the address and the postal code part, e.g.
     * "storgata 5, 1723 Sarpsborg" or "Postboks 100, 1556 Son".
     *
     * An address that does not validate is not an error: check
     * {@see AddressValidationResult::$valid}, its reasons and suggestions.
     */
    public function validate(Country $country, AddressQuery|string $address): AddressValidationResult
    {
        return $this->transport->send(new AddressValidationEndpoint($country, $address));
    }

    /**
     * Streets and places matching a name, for a street/place input with a
     * separate house number input (see {@see streetNumbers()}). Narrow a
     * complete name with ", city" or ", postal code", e.g. "storgata, son".
     *
     * @param int|null $limit results per page; Bring's default and max: 10
     */
    public function streetOrPlaceSuggestions(Country $country, string $query, ?int $page = null, ?int $limit = null): StreetsAndPlacesResponse
    {
        return $this->transport->send(new StreetOrPlaceSuggestionsEndpoint($country, $query, $page, $limit));
    }

    /** One street by its street id, e.g. "NO-0301-11704" (HTTP 404 when unknown). */
    public function street(Country $country, string $streetId): StreetOrPlace
    {
        return $this->transport->send(new StreetByIdEndpoint($country, $streetId));
    }

    /**
     * Available house numbers (with letters and address ids) of a street.
     *
     * @param int|null $limit results per page; Bring's default is 20, max 100
     */
    public function streetNumbers(Country $country, string $streetId, ?int $page = null, ?int $limit = null): StreetNumbersResponse
    {
        return $this->transport->send(new StreetNumbersEndpoint($country, $streetId, $page, $limit));
    }

    /**
     * Coming dates when the mail carrier visits the postal code.
     * Norwegian postal codes only.
     *
     * @param \DateTimeInterface|null $fromDate      first date to consider; must not be in the past
     * @param int|null                $lookAheadDays days ahead to return (Bring's default and max: 14)
     */
    public function mailboxDeliveryDates(
        Country $country,
        string $postalCode,
        ?\DateTimeInterface $fromDate = null,
        ?int $lookAheadDays = null,
    ): MailboxDeliveryDatesResponse {
        return $this->transport->send(new MailboxDeliveryDatesEndpoint($country, $postalCode, $fromDate, $lookAheadDays));
    }
}
