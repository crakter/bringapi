<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

/** `openingHoursSearchType`: only return pickup points open on this day (Bring's default: ALL_WEEKDAYS). */
enum OpeningHoursSearchType: string
{
    case ALL_WEEKDAYS = 'ALL_WEEKDAYS';
    case MONDAY = 'MONDAY';
    case TUESDAY = 'TUESDAY';
    case WEDNESDAY = 'WEDNESDAY';
    case THURSDAY = 'THURSDAY';
    case FRIDAY = 'FRIDAY';
    case SATURDAY = 'SATURDAY';
    case SUNDAY = 'SUNDAY';
}
