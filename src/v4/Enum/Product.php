<?php

declare(strict_types=1);

namespace Bring\Api\Enum;

/**
 * Bring services (products) of the Booking and Shipping Guide APIs.
 *
 * The cases are the service portfolio of
 * https://developer.bring.com/api/services/. A case value is a stable name,
 * not what Bring takes: send {@see codeFor()}, the "API Request" code for the
 * consignment's route (several parcel services have one code in Norway and
 * another cross-border).
 *
 * Retired services are kept, deprecated, so code naming them still runs;
 * Bring rejects them.
 */
enum Product: string
{
    // Parcel Norway domestic; the first three are cross-border too, see codeFor()
    case PICKUP_PARCEL = 'PICKUP_PARCEL';
    case HOME_DELIVERY_PARCEL = 'HOME_DELIVERY_PARCEL';
    case BUSINESS_PARCEL = 'BUSINESS_PARCEL';
    /** Business parcel express (4850). */
    case BUSINESS_PARCEL_EXPRESS = 'BUSINESS_PARCEL_EXPRESS';
    /** Home mailbox parcel (3584). */
    case MAILBOX_PARCEL = 'MAILBOX_PARCEL';
    /** Home mailbox parcel RFID (3570). */
    case MAILBOX_PARCEL_TRACKED = 'MAILBOX_PARCEL_TRACKED';
    /** Pakkeboks (5801), parcel lockers in Norway. Needs a customer setup. */
    case PAKKEBOKS = 'PAKKEBOKS';
    /** Return from pick-up point (9300) in Norway, PickUp Parcel Return (0341) elsewhere. */
    case RETURN_PICKUP_PARCEL = 'PICKUP_PARCEL_RETURN';
    /** Return parcel to business (9350). */
    case RETURN_PARCEL_TO_BUSINESS = 'RETURN_PARCEL_TO_BUSINESS';
    /** Return business parcel (9000) in Norway, Business Parcel Return (0331) elsewhere. */
    case RETURN_BUSINESS_PARCEL = 'BUSINESS_PARCEL_RETURN';
    /** Return express (9600). */
    case RETURN_EXPRESS = 'RETURN_EXPRESS';
    /** C2C Mailbox (5900). Needs a customer setup. */
    case C2C_MAILBOX = 'C2C_MAILBOX';
    /** C2C Parcel Locker (5901). Needs a customer setup. */
    case C2C_PARCEL_LOCKER = 'C2C_PARCEL_LOCKER';
    /** C2C PiB/Manned Pickup Point (5902). Needs a customer setup. */
    case C2C_PICKUP_POINT = 'C2C_PICKUP_POINT';

    // Parcel Sweden, Denmark, Finland & Parcel Norway cross-border
    /** PickUp Parcel Bulk (0342). Needs a bulk setup. */
    case PICKUP_PARCEL_BULK = 'PICKUP_PARCEL_BULK';
    /** Business Parcel Bulk (0332). Needs a bulk setup. */
    case BUSINESS_PARCEL_BULK = 'BUSINESS_PARCEL_BULK';
    /** PickUp Parcel Return Bulk (0343). Needs a return setup. */
    case RETURN_PICKUP_PARCEL_BULK = 'PICKUP_PARCEL_RETURN_BULK';
    /** Business Parcel Return Bulk (0333). Needs a return setup. */
    case RETURN_BUSINESS_PARCEL_BULK = 'BUSINESS_PARCEL_RETURN_BULK';
    /** Parcel Locker (0344). Agreement prices only. */
    case PARCEL_LOCKER = 'PARCEL_LOCKER';
    /** Bring Pack (0360), C2C. Needs a customer setup. */
    case BRING_PACK = 'BRING_PACK';

    // Cargo Norway domestic; BUSINESS_PALLET is 5400 in Norway, see codeFor()
    case BUSINESS_PALLET = 'BUSINESS_PALLET';
    /** Business groupage (5100). */
    case BUSINESS_GROUPAGE = 'BUSINESS_GROUPAGE';
    /** Business before 07:00 (5200). */
    case BUSINESS_BEFORE_0700 = 'BUSINESS_BEFORE_0700';
    /** Business partload (5300). */
    case BUSINESS_PARTLOAD = 'BUSINESS_PARTLOAD';
    /** Return business groupage (9100). */
    case RETURN_BUSINESS_GROUPAGE = 'RETURN_BUSINESS_GROUPAGE';

    // Cargo Sweden domestic
    /** Groupage (3050). */
    case GROUPAGE_SWEDEN = 'GROUPAGE_SWEDEN';
    /** Partload (3267). */
    case PARTLOAD_SWEDEN = 'PARTLOAD_SWEDEN';

    // Cargo international
    /** International Freight Forwarding (4000). */
    case INTERNATIONAL_FREIGHT_FORWARDING = 'INTERNATIONAL_FREIGHT_FORWARDING';

    // Home Delivery; all need a customer setup
    /** Home Delivery Indoor (2870). */
    case HOME_DELIVERY_INDOOR = 'HOME_DELIVERY_INDOOR';
    /** Home Delivery Single Indoor (3150). Not available in the Booking API. */
    case HOME_DELIVERY_SINGLE_INDOOR = 'HOME_DELIVERY_SINGLE_INDOOR';
    /** Home Delivery Curbside (3123). */
    case HOME_DELIVERY_CURBSIDE = 'HOME_DELIVERY_CURBSIDE';
    /** Home Delivery Curbside Evening (3457). */
    case HOME_DELIVERY_CURBSIDE_EVENING = 'HOME_DELIVERY_CURBSIDE_EVENING';
    /** Urban Home Delivery (3332). */
    case URBAN_HOME_DELIVERY = 'URBAN_HOME_DELIVERY';
    /** Home Delivery Return (2778). */
    case HOME_DELIVERY_RETURN = 'HOME_DELIVERY_RETURN';
    /** Indoor Return (3578). */
    case RETURN_INDOOR = 'RETURN_INDOOR';
    /** Curbside Return (3577). */
    case RETURN_CURBSIDE = 'RETURN_CURBSIDE';

    // Courier and Express; all need a customer setup
    case LONG_DISTANCE_COURIER = 'LONG_DISTANCE_COURIER';
    case PREMIUM_COURIER = 'PREMIUM_COURIER';
    case STANDARD_COURIER = 'STANDARD_COURIER';
    case ECONOMY_COURIER = 'ECONOMY_COURIER';
    case LONG_DISTANCE_COURIER_TRUCK = 'LONG_DISTANCE_COURIER_TRUCK';
    case PREMIUM_COURIER_TRUCK = 'PREMIUM_COURIER_TRUCK';
    case STANDARD_COURIER_TRUCK = 'STANDARD_COURIER_TRUCK';
    case ECONOMY_COURIER_TRUCK = 'ECONOMY_COURIER_TRUCK';
    case PREMIUM_COURIER_BICYCLE = 'PREMIUM_COURIER_BICYCLE';
    case STANDARD_COURIER_BICYCLE = 'STANDARD_COURIER_BICYCLE';
    case ECONOMY_COURIER_BICYCLE = 'ECONOMY_COURIER_BICYCLE';
    case COURIER_DISTRIBUTION = 'COURIER_DISTRIBUTION';
    case COURIER_DISTRIBUTION_PALLET = 'COURIER_DISTRIBUTION_PALLET';
    case SAME_DAY_DISTRIBUTION_TEMP = 'SAME_DAY_DISTRIBUTION_TEMP';
    /** Same day distribution parcel (3620); with AdditionalService::EXPRESS it replaces Express Nordic 09.00. */
    case SAME_DAY_DISTRIBUTION_PARCEL = 'SAME_DAY_DISTRIBUTION_PARCEL';
    case SAME_DAY_DISTRIBUTION_PALLET = 'SAME_DAY_DISTRIBUTION_PALLET';

    // Supply base logistics
    /** Supply Base Logistics (3050), requested as OIL_EXPRESS. */
    case SUPPLY_BASE_LOGISTICS = 'SUPPLY_BASE_LOGISTICS';
    /** Project Logistics (3050), requested as PROJECT_LOGISTICS. Needs a customer setup. */
    case PROJECT_LOGISTICS = 'PROJECT_LOGISTICS';

    // Letter
    case LETTER_NORWAY_SMALL = 'LETTER_NORWAY_SMALL';
    case LETTER_NORWAY_LARGE = 'LETTER_NORWAY_LARGE';
    case LETTER_INTERNATIONAL_SMALL = 'LETTER_INTERNATIONAL_SMALL';
    case LETTER_INTERNATIONAL_LARGE = 'LETTER_INTERNATIONAL_LARGE';
    case LETTER_PARCEL_NORWAY = 'LETTER_PARCEL_NORWAY';
    case LETTER_PARCEL_NORWAY_LARGE = 'LETTER_PARCEL_NORWAY_LARGE';
    case LETTER_PACKET = 'LETTER_PACKET';

    // Retired
    /**
     * @deprecated Express Nordic 09.00 (0335) was decommissioned on 1 September
     *             2026; Bring points to SAME_DAY_DISTRIBUTION_PARCEL with
     *             AdditionalService::EXPRESS. This case has always been sent
     *             as 4850, Business parcel express, and still is: use
     *             BUSINESS_PARCEL_EXPRESS for that.
     */
    case EXPRESS_NORDIC_0900 = 'EXPRESS_NORDIC_0900';
    /** @deprecated Express Nordic 09.00 Bulk (0334) was decommissioned on 1 January 2026. */
    case EXPRESS_NORDIC_0900_BULK = 'EXPRESS_NORDIC_0900_BULK';
    /** @deprecated legacy courier service, decommissioned on 1 January 2026; see the Courier and Express cases */
    case EXPRESS_NORDIC_SAME_DAY = 'EXPRESS_NORDIC_SAME_DAY';
    /** @deprecated legacy courier service, decommissioned on 1 January 2026; see the Courier and Express cases */
    case EXPRESS_INTERNATIONAL_0900 = 'EXPRESS_INTERNATIONAL_0900';
    /** @deprecated legacy courier service, decommissioned on 1 January 2026; see the Courier and Express cases */
    case EXPRESS_INTERNATIONAL_1200 = 'EXPRESS_INTERNATIONAL_1200';
    /** @deprecated legacy courier service, decommissioned on 1 January 2026; see the Courier and Express cases */
    case EXPRESS_INTERNATIONAL = 'EXPRESS_INTERNATIONAL';
    /** @deprecated legacy courier service, decommissioned on 1 January 2026; see the Courier and Express cases */
    case EXPRESS_ECONOMY = 'EXPRESS_ECONOMY';
    /** @deprecated not in Bring's service portfolio; use BUSINESS_PALLET */
    case BUSINESS_PARCEL_HALFPALLET = 'BUSINESS_PARCEL_HALFPALLET';
    /** @deprecated not in Bring's service portfolio; use BUSINESS_PALLET */
    case BUSINESS_PARCEL_QUARTERPALLET = 'BUSINESS_PARCEL_QUARTERPALLET';
    /** @deprecated use BUSINESS_GROUPAGE, the same service (5100) under Bring's name */
    case CARGO_GROUPAGE = 'CARGO_GROUPAGE';
    /** @deprecated not in Bring's service portfolio; use HOME_DELIVERY_RETURN (2778) or RETURN_PICKUP_PARCEL */
    case RETURN_HOME_DELIVERY_PARCEL = 'HOME_DELIVERY_PARCEL_RETURN';
    /** @deprecated Bring has no pallet return; this is sent as 9100, use RETURN_BUSINESS_GROUPAGE */
    case RETURN_BUSINESS_PALLET = 'BUSINESS_PALLET_RETURN';

    /**
     * The service code Bring's Shipping Guide and Booking APIs take as
     * product `id` for a consignment from $from to $to.
     *
     * Codes are the "API Request" column of Bring's service portfolio,
     * https://developer.bring.com/api/services/. Several products are one
     * service family with a domestic-Norway code and a code for every other
     * route (cross-border, and domestic Sweden/Denmark):
     *
     * | case                   | Norway → Norway | any other route |
     * |------------------------|-----------------|-----------------|
     * | PICKUP_PARCEL          | 5800            | 0340            |
     * | BUSINESS_PARCEL        | 5000            | 0330            |
     * | HOME_DELIVERY_PARCEL   | 5600            | 0349            |
     * | BUSINESS_PALLET        | 5400            | 0336            |
     * | RETURN_PICKUP_PARCEL   | 9300            | 0341            |
     * | RETURN_BUSINESS_PARCEL | 9000            | 0331            |
     *
     * Svalbard is Norway here: Bring addresses it by its Norwegian postal
     * codes with country NO.
     *
     * Not every code serves every route: since 27 May 2026 0330, 0340 and
     * 0349 no longer leave Finland, and 0332/0342 (and, for now, 0336) no
     * longer go from Norway to Finland. Bring answers such a request with an
     * error on the product, as it does for a retired service, whose enum
     * value is returned here.
     */
    public function codeFor(Country $from, Country $to): string
    {
        $domesticNorway = $from === Country::NO && $to === Country::NO;

        return match ($this) {
            self::PICKUP_PARCEL => $domesticNorway ? '5800' : '0340',
            self::BUSINESS_PARCEL => $domesticNorway ? '5000' : '0330',
            self::HOME_DELIVERY_PARCEL => $domesticNorway ? '5600' : '0349',
            self::BUSINESS_PALLET => $domesticNorway ? '5400' : '0336',
            self::RETURN_PICKUP_PARCEL => $domesticNorway ? '9300' : '0341',
            self::RETURN_BUSINESS_PARCEL => $domesticNorway ? '9000' : '0331',
            self::BUSINESS_PARCEL_EXPRESS, self::EXPRESS_NORDIC_0900 => '4850',
            self::MAILBOX_PARCEL => '3584',
            self::MAILBOX_PARCEL_TRACKED => '3570',
            self::PAKKEBOKS => '5801',
            self::RETURN_PARCEL_TO_BUSINESS => '9350',
            self::RETURN_EXPRESS => '9600',
            self::C2C_MAILBOX => '5900',
            self::C2C_PARCEL_LOCKER => '5901',
            self::C2C_PICKUP_POINT => '5902',
            self::PICKUP_PARCEL_BULK => '0342',
            self::BUSINESS_PARCEL_BULK => '0332',
            self::RETURN_PICKUP_PARCEL_BULK => '0343',
            self::RETURN_BUSINESS_PARCEL_BULK => '0333',
            self::PARCEL_LOCKER => '0344',
            self::BRING_PACK => '0360',
            self::BUSINESS_GROUPAGE, self::CARGO_GROUPAGE => '5100',
            self::BUSINESS_BEFORE_0700 => '5200',
            self::BUSINESS_PARTLOAD => '5300',
            self::RETURN_BUSINESS_GROUPAGE, self::RETURN_BUSINESS_PALLET => '9100',
            self::GROUPAGE_SWEDEN => '3050',
            self::PARTLOAD_SWEDEN => '3267',
            self::INTERNATIONAL_FREIGHT_FORWARDING => '4000',
            self::HOME_DELIVERY_INDOOR => '2870',
            self::HOME_DELIVERY_SINGLE_INDOOR => '3150',
            self::HOME_DELIVERY_CURBSIDE => '3123',
            self::HOME_DELIVERY_CURBSIDE_EVENING => '3457',
            self::URBAN_HOME_DELIVERY => '3332',
            self::HOME_DELIVERY_RETURN => '2778',
            self::RETURN_INDOOR => '3578',
            self::RETURN_CURBSIDE => '3577',
            self::LONG_DISTANCE_COURIER => '3624',
            self::PREMIUM_COURIER => '3625',
            self::STANDARD_COURIER => '3627',
            self::ECONOMY_COURIER => '3629',
            self::LONG_DISTANCE_COURIER_TRUCK => '3654',
            self::PREMIUM_COURIER_TRUCK => '3655',
            self::STANDARD_COURIER_TRUCK => '3657',
            self::ECONOMY_COURIER_TRUCK => '3659',
            self::PREMIUM_COURIER_BICYCLE => '3665',
            self::STANDARD_COURIER_BICYCLE => '3667',
            self::ECONOMY_COURIER_BICYCLE => '3669',
            self::COURIER_DISTRIBUTION => '3270',
            self::COURIER_DISTRIBUTION_PALLET => '3271',
            self::SAME_DAY_DISTRIBUTION_TEMP => '3619',
            self::SAME_DAY_DISTRIBUTION_PARCEL => '3620',
            self::SAME_DAY_DISTRIBUTION_PALLET => '3621',
            self::SUPPLY_BASE_LOGISTICS => 'OIL_EXPRESS',
            self::PROJECT_LOGISTICS => 'PROJECT_LOGISTICS',
            self::LETTER_NORWAY_SMALL => '3634',
            self::LETTER_NORWAY_LARGE => '3635',
            self::LETTER_INTERNATIONAL_SMALL => '3636',
            self::LETTER_INTERNATIONAL_LARGE => '3637',
            self::LETTER_PARCEL_NORWAY => '3638',
            self::LETTER_PARCEL_NORWAY_LARGE => '3650',
            self::LETTER_PACKET => '3639',
            self::EXPRESS_NORDIC_0900_BULK,
            self::EXPRESS_NORDIC_SAME_DAY,
            self::EXPRESS_INTERNATIONAL_0900,
            self::EXPRESS_INTERNATIONAL_1200,
            self::EXPRESS_INTERNATIONAL,
            self::EXPRESS_ECONOMY,
            self::BUSINESS_PARCEL_HALFPALLET,
            self::BUSINESS_PARCEL_QUARTERPALLET,
            self::RETURN_HOME_DELIVERY_PARCEL => $this->value,
        };
    }

    /**
     * The numeric code of a few domestic-Norway services, as the v3 SDK
     * used them.
     *
     * @deprecated use {@see codeFor()}, which knows the route and covers
     *             every service
     */
    public function legacyNumericCode(): ?int
    {
        return match ($this) {
            self::PICKUP_PARCEL => 5800,
            self::BUSINESS_PARCEL => 5000,
            self::EXPRESS_NORDIC_0900 => 4850,
            self::MAILBOX_PARCEL => 3584,
            self::MAILBOX_PARCEL_TRACKED => 3570,
            default => null,
        };
    }

    /**
     * The Shipping Guide product id of a few services, assuming a
     * domestic-Norway consignment; null for the others. EXPRESS_NORDIC_0900
     * is 4850, Business parcel express.
     *
     * @deprecated these are the domestic-Norway codes only; cross-border and
     *             Swedish/Danish consignments use other codes. Use
     *             {@see codeFor()}, which knows the route.
     */
    public function shippingGuideCode(): ?string
    {
        return match ($this) {
            self::PICKUP_PARCEL => '5800',
            self::HOME_DELIVERY_PARCEL => '5600',
            self::BUSINESS_PARCEL => '5000',
            self::EXPRESS_NORDIC_0900 => '4850',
            self::MAILBOX_PARCEL => '3584',
            self::MAILBOX_PARCEL_TRACKED => '3570',
            default => null,
        };
    }

    /**
     * Product identifier as Bring's Booking API expects it in product.id.
     *
     * The Booking API takes numeric service codes (e.g. "5000" for
     * BUSINESS_PARCEL, "9000" for BUSINESS_PARCEL_RETURN) — the same
     * codes the v3 SDK used. Sending the v2 Shipping-Guide string name
     * (BUSINESS_PARCEL, …) makes Bring's gateway look it up in the
     * international catalog and reject Norway→Norway routes with
     * BOOK-INPUT-025 / BOOK_VALIDATION-014 ("product not available
     * between the given countries" / "customs declarations required for
     * exporting from Norway"), even though the parties are both NO.
     *
     * Every service is sent as its domestic-Norway code from
     * {@see codeFor()}, except HOME_DELIVERY_PARCEL and BUSINESS_PALLET:
     * those have always gone out under their name, which the services page
     * also lists as the request code of the cross-border services 0349 and
     * 0336, and keep doing so.
     *
     * @deprecated assumes a domestic-Norway consignment, so cross-border
     *             BUSINESS_PARCEL and PICKUP_PARCEL bookings get the
     *             domestic code. Use {@see codeFor()} with the sender's
     *             and recipient's countries.
     */
    public function bookingProductId(): string
    {
        return match ($this) {
            self::HOME_DELIVERY_PARCEL, self::BUSINESS_PALLET => $this->value,
            default => $this->codeFor(Country::NO, Country::NO),
        };
    }
}
