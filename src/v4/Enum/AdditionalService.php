<?php

declare(strict_types=1);

namespace Bring\Api\Enum;

/**
 * Value added services (VAS) of Bring's Booking and Shipping Guide APIs.
 *
 * The value of every case that is not deprecated is the code the Booking
 * API takes as `additionalServices[].id` — the "API request codes" of
 * https://developer.bring.com/api/services/#value-added-services-vas.
 * The Shipping Guide takes the same code for all of them except five
 * installation/return services, which it names by a word: use
 * {@see shippingGuideCode()} when building a Shipping Guide request.
 *
 * Which services a product accepts is listed per service on that page;
 * Bring answers an inapplicable one with ADDITIONAL_SERVICE_NOT_APPLICABLE.
 */
enum AdditionalService: string
{
    case AGE_CHECK = '1229';
    case AGREED_DELIVERY = '1142';
    case BOAT_DELIVERY = '1362';
    case BRING_PACK_LARGE = '1377';
    case BRING_PACK_XL = '1378';
    case CARRY_SERVICE_OVERSIZE = '1140';
    /** Cash on delivery (Postoppkrav), as listed for Pickup parcel (5800). */
    case POSTOPPKRAV = '1000';
    /** Cash on delivery (Postoppkrav), as listed for PickUp Parcel Bulk (0342). */
    case POSTOPPKRAV_PICKUP_PARCEL_BULK = '0051';
    /** Shipping Guide: CUSTOM_INSTALLATION. */
    case CUSTOMIZED_INSTALLATION = '1125';
    case DANGEROUS_GOODS = '1245';
    case DELIVERY_BEFORE_0900 = '1250';
    case DELIVERY_BEFORE_1200 = '0079';
    case DELIVERY_BEHIND_LOCKED_DOOR = '1284';
    /** Delivery indoors. */
    case INDOOR_DELIVERY = '0039';
    case DELIVERY_NOTIFICATION_TO_SENDER = '1094';
    /**
     * Delivery outside the door. No longer needed for Home mailbox parcel
     * (3584/3570), which falls back to it by default since 26.01.2026.
     */
    case DELIVERY_OUTSIDE_THE_DOOR = '1081';
    /** Desktop delivery (Spesielle leveringsbetingelser). */
    case DESKTOP_DELIVERY = '1163';
    /** eAdvising: digital notification by SMS and/or e-mail. */
    case EVARSLING = '2084';
    case ELECTRONIC_NOTIFICATION_TO_THIRD_PARTY = '1095';
    /** Express for the courier distribution services (3270, 3271, 3619-3621). */
    case EXPRESS = '1171';
    /** Express for Supply Base Logistics and Project Logistics. */
    case OX_EXPRESS = 'OX_EXPRESS';
    case FROST_FREE = '2141';
    case ID_VERIFICATION = '1133';
    case ID_VERIFICATION_PARCEL_LOCKER = '1395';
    case INDIVIDUAL_VERIFICATION = '1134';
    case INSIDE_DOOR_DELIVERY = '1334';
    case INSTALLATION_DETAILS = '1380';
    case INSTALLATION_FAN_SMALL = '1128';
    case LABEL_FREE = '1288';
    case LIMITED_QUANTITIES = '0003';
    case MECHANICAL_INSTALLATION = '1141';
    /** C2C parcel size category Medium (5900-5902). */
    case MEDIUM = '2529';
    case NOTIFICATION_BY_LETTER = '2086';
    case ONE_DELIVERY_ATTEMPT_THEN_PICKUP_POINT = '1178';
    case OVERSIZED = '1273';
    /** Pickup at the sender. Added automatically for Business groupage (5100). */
    case PICKUP = '1073';
    /** Shipping Guide: RECYCLE. */
    case RECYCLE_WHITE_GOODS = '1123';
    case REGISTERED = '2000';
    case REMOVE_PALLETS = '2221';
    case REUSABLE_PACKAGING = '1385';
    /** Same day delivery, e.g. for Parcel home plus (5600). */
    case SAME_DAY_DELIVERY = '2012';
    case SATURDAY_DELIVERY = '1062';
    case SEVEN_DAYS_PICKUP_DEADLINE = '1371';
    case SIGNATURE_REQUIRED = '1280';
    /** C2C parcel size category Small (5900-5902). */
    case SMALL = '2528';
    /** Social check (Sosial kontroll). */
    case SOCIAL_CONTROL = '1082';
    case SPECIAL_GOODS = '2142';
    /** Shipping Guide: STANDARD_INSTALLATION. */
    case STANDARD_INSTALLATION = '1124';
    /** Shipping Guide: SWAP. */
    case SWAP = '1122';
    case TAILLIFT_DELIVERY = '1274';
    case TAILLIFT_PICK_UP = '1275';
    case TELEPHONE_NOTIFICATION = '1149';
    case TEMPERATURE_CONTROLLED_TRANSPORT = '1083';
    case TIME_CERTAIN_DELIVERY = '1170';
    case TIME_WINDOW_PICK_UP = '2161';
    case TRACKING = '2082';
    case TV_INSTALLATION = '1127';
    case TWO_DELIVERY_ATTEMPTS = '1179';
    case TWO_DELIVERY_ATTEMPTS_THEN_RETURN = '1283';
    case UNATTENDED_DELIVERY_WITH_PHOTO = '0041';
    /** Shipping Guide: UNWRAP. */
    case UNWRAPPING = '1139';
    /** One of the two codes listed as "VAS for Business Pallet" (0336). */
    case BUSINESS_PALLET_0061 = '0061';
    /** One of the two codes listed as "VAS for Business Pallet" (0336). */
    case BUSINESS_PALLET_0062 = '0062';

    /** @deprecated Cargo insurance (0068) was discontinued on 1 July 2026; Bring has no replacement. */
    case INSURANCE = 'INSURANCE';
    /** @deprecated not a Bring service code; there is no equivalent in the current portfolio */
    case OPPDAGT = 'OPPDAGT';
    /** @deprecated not a Bring service code; there is no equivalent in the current portfolio */
    case FRAGTBREVS_KOPI = 'FRAGTBREVS_KOPI';
    /** @deprecated not a Bring service code; see {@see INSIDE_DOOR_DELIVERY} or {@see INDOOR_DELIVERY} */
    case DELIVERY_ON_FLOOR = 'DELIVERY_ON_FLOOR';
    /** @deprecated not a Bring service code; see {@see DELIVERY_OUTSIDE_THE_DOOR} */
    case SIMPLIFIED_DELIVERY = 'SIMPLIFIED_DELIVERY';
    /** @deprecated not a Bring service code; there is no equivalent in the current portfolio */
    case FLEX_DELIVERY = 'FLEX_DELIVERY';
    /** @deprecated not a Bring service code; there is no equivalent in the current portfolio */
    case PICK_UP_AT_TERMINAL = 'PICK_UP_AT_TERMINAL';
    /** @deprecated not a Bring service code; see {@see DANGEROUS_GOODS} or {@see LIMITED_QUANTITIES} */
    case INCLUDED_HANDLING_ADR = 'INCLUDED_HANDLING_ADR';

    /**
     * The code the Booking API takes; the same as the case value.
     */
    public function bookingCode(): string
    {
        return $this->value;
    }

    /**
     * The code the Shipping Guide takes as `additionalServices[].id`.
     *
     * The same as the Booking code except for five services the services
     * page lists under a word for the Shipping Guide.
     */
    public function shippingGuideCode(): string
    {
        return match ($this) {
            self::CUSTOMIZED_INSTALLATION => 'CUSTOM_INSTALLATION',
            self::RECYCLE_WHITE_GOODS => 'RECYCLE',
            self::STANDARD_INSTALLATION => 'STANDARD_INSTALLATION',
            self::SWAP => 'SWAP',
            self::UNWRAPPING => 'UNWRAP',
            default => $this->value,
        };
    }
}
