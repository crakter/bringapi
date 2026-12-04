<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * options.label.generation of a booking request. NONE (no label) needs a
 * customer feature set up with Bring; otherwise Bring answers
 * BOOK_VALIDATION-053 "Missing customer specific feature, customer is not
 * allowed to use the requested label option".
 */
enum LabelGeneration: string
{
    /** Generate a label (Bring's default). */
    case DEFAULT = 'DEFAULT';

    /** Do not generate a label. */
    case NONE = 'NONE';
}
