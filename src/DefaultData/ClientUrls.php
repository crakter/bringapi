<?php

declare(strict_types=1);

/*
 * This file is part of the BringApi package.
 *
 * (c) Martin Madsen <crakter@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Crakter\BringApi\DefaultData;

/**
 * BringApi ClientUrls
 *
 * Specify which client urls are available by Bring Api
 *
 * Quick example: <code>ClientUrls::REPORTS_LIST_AVAILABLE_CUSTOMERS</code>
 *
 * @author Martin Madsen <crakter@gmail.com>
 */
abstract class ClientUrls
{
    use \Crakter\BringApi\Traits\Validate;

    /**
     * Links for Reports API
     */
    // %s is returnFileType.
    public const REPORTS_LIST_AVAILABLE_CUSTOMERS = 'https://www.mybring.com/reports/api/generate.%s';
    // 1st %s is CustomerNumber & 2nd %s is returnFileType.
    public const REPORTS_LIST_AVAILABLE_REPORTS_CUSTOMER = 'https://www.mybring.com/reports/api/generate/%s.%s';
    // 1st %s is CustomerNumber & 2nd %s is reportTypeId & 3rd %s is returnFileType.
    public const REPORTS_GENERATE = 'https://www.mybring.com/reports/api/generate/%s/%s.%s';
    // 1st %s is reportTypeId & 2rd %s is returnFileType.
    public const REPORTS_CHECK_STATUS_OF_REPORT = 'https://www.mybring.com/reports/api/report/%s/status.%s';
    // 1st %s is reportTypeId & 2rd %s is returnFileType.
    public const REPORTS_GET_REPORT = 'https://www.mybring.com/reports/api/report/%s.%s';
    // 1st %s is CustomerNumber or GroupId & 2rd %s is returnFileType.
    public const REPORTS_LIST_INVOICE_NUMBERS = 'https://www.mybring.com/invoicearchive/api/invoices/%s.%s';

    /**
     * Links for Tracking Api
     */
    /**
     * @deprecated Bring rejects unauthenticated Tracking API requests since
     *             13 May 2024 (HTTP 401). TrackingEndpoint no longer uses this
     *             URL and requires an Authorization module; use
     *             TRACKING_LOGGED_IN.
     */
    public const TRACKING_NOT_LOGGED_IN = 'https://tracking.bring.com/tracking.%s';
    // Documented Tracking API endpoint: GET /tracking/api/{version}/tracking.{extension}.
    public const TRACKING_LOGGED_IN = 'https://api.bring.com/tracking/api/v2/tracking.%s';
    // %s is eventSet[].recipientSignature.linkToImage from a tracking
    // response, e.g. "api/parcel-hub/signature?consignmentItemNumber=...&imageName=...".
    // Bring documents only that relative link; it is resolved against the
    // Tracking API base URL (https://api.bring.com/tracking/). The previous
    // www.mybring.com/tracking/ base is not documented.
    public const TRACKING_SIGNATURE = 'https://api.bring.com/tracking/%s';

    /**
     * Link for Postal Code
     *
     * @deprecated Not documented by Bring any more (it still answers). Bring
     *             documents postal code lookups under the Postal Code API
     *             (https://api.bring.com/address/api/{country-code}/postal-codes);
     *             use Bring\Api\ApiClient::address() (AddressApi) instead.
     */
    public const POSTALCODE_API = 'https://api.bring.com/shippingguide/api/postalCode.%s';

    /**
     * Links for Shipping Guide
     *
     * These GET endpoints are not documented by Bring any more; the only
     * documented Shipping Guide endpoint is
     * POST https://api.bring.com/shippingguide/api/v2/products.
     */
    /** @deprecated Undocumented GET endpoint. Use Bring\Api\ApiClient::shippingGuide() (ShippingGuideApi). */
    public const SHIPPINGGUIDE_SHIPMENT_PRICES = 'https://api.bring.com/shippingguide/v2/products/price';
    /** @deprecated Undocumented GET endpoint. Use Bring\Api\ApiClient::shippingGuide() (ShippingGuideApi). */
    public const SHIPPINGGUIDE_SHIPMENT_DELIVERY_TIME = 'https://api.bring.com/shippingguide/v2/products/expectedDelivery';
    /** @deprecated Undocumented GET endpoint. Use Bring\Api\ApiClient::shippingGuide() (ShippingGuideApi). */
    public const SHIPPINGGUIDE_SHIPMENT_ALL = 'https://api.bring.com/shippingguide/v2/products';

    /**
     * Links for Booking API
     */
    // Customer Info API, "List customer numbers and services" (JSON only).
    // Replaces the undocumented https://api.bring.com/booking/api/customers.%s;
    // the response shape is the same: {"customers":[{countryCode,
    // customerNumber, name, products[]}]}.
    public const BOOKING_LIST_CUSTOMER_NUMBERS = 'https://api.bring.com/customer-info/customers';
    // Documented "Make a booking" endpoint (POST /booking/api/create). The
    // undocumented /booking/api/booking alias was used before 4.x.
    public const BOOKING_BOOK_SHIPMENTS = 'https://api.bring.com/booking/api/create';
    /**
     * @deprecated Not documented by Bring any more. Pickups are now ordered
     *             through the Pickup API (POST https://api.bring.com/pickup/api/create),
     *             whose body differs (required `service` PARCEL|CARGO,
     *             pickupAddress.street/email/phoneNumber, pickupDetails.packages
     *             {count, weightInGrams, volumeInDm3} instead of
     *             parcelsInformation/cargoInformation), so the legacy
     *             OrderPickupsEntity cannot be sent there unchanged.
     */
    public const BOOKING_ORDER_PICKUPS = 'https://api.bring.com/booking/api/pickupOrder';
}
