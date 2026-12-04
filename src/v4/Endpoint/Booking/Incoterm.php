<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * product.incotermRule — see https://developer.bring.com/api/booking/incoterms/.
 */
enum Incoterm: string
{
    case EXW = 'EXW';
    case FCA = 'FCA';
    case FAS = 'FAS';
    case FOB = 'FOB';
    case CFR = 'CFR';
    case CIF = 'CIF';
    case CPT = 'CPT';
    case CIP = 'CIP';
    case DPU = 'DPU';
    case DAP = 'DAP';
    case DDP = 'DDP';
}
