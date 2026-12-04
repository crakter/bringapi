<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

/**
 * Report type IDs ({apiDefinitionId}) Bring has announced as replacements,
 * and a lookup from the IDs it is retiring to them.
 *
 * Which report types a customer may use is still discovered with
 * {@see ReportsApi::listAvailableReportsForCustomer()}; this class only
 * helps migrate away from IDs Bring is removing:
 *
 *  - January 2027: the per-event parcel status reports, replaced by
 *    PARCELS_COMPLETE_STATUS and PARCELS_INTERNATIONAL_COMPLETE_STATUS
 *  - May 2027: CARGO_COMPLETE_STATUS_INCLUDING_FREIGHT_COST_CMN and
 *    CARGO-DELIVERED_TO_RECIPIENT_WITH_PRICE, replaced by
 *    CARGO_FINAL_FREIGHT_CALCULATION
 *  - the ENVIRONMENT_REPORT_* emission reports, which get no new data
 *    since December 2025, replaced by the *_EMISSIONS_PER_* reports
 */
final class ReportType
{
    public const PARCELS_COMPLETE_STATUS = 'PARCELS_COMPLETE_STATUS';
    public const PARCELS_INTERNATIONAL_COMPLETE_STATUS = 'PARCELS_INTERNATIONAL_COMPLETE_STATUS';
    public const CARGO_FINAL_FREIGHT_CALCULATION = 'CARGO_FINAL_FREIGHT_CALCULATION';
    public const PARCELS_EMISSIONS_PER_SHIPMENT = 'PARCELS_EMISSIONS_PER_SHIPMENT';
    public const PARCELS_EMISSIONS_PER_MONTH = 'PARCELS_EMISSIONS_PER_MONTH';
    public const CARGO_EMISSIONS_PER_SHIPMENT = 'CARGO_EMISSIONS_PER_SHIPMENT';
    public const CARGO_EMISSIONS_PER_MONTH = 'CARGO_EMISSIONS_PER_MONTH';
    public const PARCELS_INTERNATIONAL_EMISSIONS_PER_SHIPMENT = 'PARCELS_INTERNATIONAL_EMISSIONS_PER_SHIPMENT';
    public const PARCELS_INTERNATIONAL_EMISSIONS_PER_MONTH = 'PARCELS_INTERNATIONAL_EMISSIONS_PER_MONTH';

    /**
     * Retiring ID => replacement IDs. Four parcel status IDs appear in both
     * Bring's domestic and international lists, so they have two
     * candidates; which one applies depends on the customer.
     */
    private const REPLACEMENTS = [
        'PARCELS-PRE_NOTIFICATION_RECEIVED' => [self::PARCELS_COMPLETE_STATUS, self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-OUT_FOR_DELIVERY' => [self::PARCELS_COMPLETE_STATUS, self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-DELIVERED' => [self::PARCELS_COMPLETE_STATUS, self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-RETURNED' => [self::PARCELS_COMPLETE_STATUS, self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-RECEIVED_BY_BRING' => [self::PARCELS_COMPLETE_STATUS],
        'PARCELS-NOT_COLLECTED_AT_PICKUPPOINT' => [self::PARCELS_COMPLETE_STATUS],
        'PARCELS-LAST_STATUS' => [self::PARCELS_COMPLETE_STATUS],
        'PARCELS-DELIVERY-ATTEMPTED' => [self::PARCELS_COMPLETE_STATUS],
        'PARCELS-INTERNATIONAL-RECEIVED_BY_BRING' => [self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-INTERNATIONAL-NOT_COLLECTED_AT_PICKUPPOINT' => [self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-INTERNATIONAL-LAST_STATUS' => [self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'PARCELS-INTERNATIONAL-DELIVERY-ATTEMPTED' => [self::PARCELS_INTERNATIONAL_COMPLETE_STATUS],
        'CARGO_COMPLETE_STATUS_INCLUDING_FREIGHT_COST_CMN' => [self::CARGO_FINAL_FREIGHT_CALCULATION],
        'CARGO-DELIVERED_TO_RECIPIENT_WITH_PRICE' => [self::CARGO_FINAL_FREIGHT_CALCULATION],
        'ENVIRONMENT_REPORT_PER_CONSIGNMENT' => [self::PARCELS_EMISSIONS_PER_SHIPMENT],
        'ENVIRONMENT_REPORT_PER_MONTH' => [self::PARCELS_EMISSIONS_PER_MONTH],
        'CARGO-ENVIRONMENT_REPORT_PER_CONSIGNMENT' => [self::CARGO_EMISSIONS_PER_SHIPMENT],
        'CARGO-ENVIRONMENT_REPORT_PER_MONTH' => [self::CARGO_EMISSIONS_PER_MONTH],
        'ENVIRONMENT_REPORT_INTERNATIONAL_PER_CONSIGNMENT' => [self::PARCELS_INTERNATIONAL_EMISSIONS_PER_SHIPMENT],
        'ENVIRONMENT_REPORT_INTERNATIONAL_PER_MONTH' => [self::PARCELS_INTERNATIONAL_EMISSIONS_PER_MONTH],
    ];

    private function __construct()
    {
    }

    /**
     * The report type IDs Bring names as replacement for $reportTypeId, or
     * an empty list if Bring has not announced its removal.
     *
     * @return list<string>
     */
    public static function replacementsFor(string $reportTypeId): array
    {
        return self::REPLACEMENTS[$reportTypeId] ?? [];
    }

    /** True if Bring has announced that $reportTypeId is being removed or no longer gets new data. */
    public static function isRetiring(string $reportTypeId): bool
    {
        return isset(self::REPLACEMENTS[$reportTypeId]);
    }
}
