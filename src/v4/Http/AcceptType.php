<?php

declare(strict_types=1);

namespace Bring\Api\Http;

enum AcceptType: string
{
    case JSON = 'application/json';
    case XML = 'application/xml';
    case XLS = 'application/vnd.ms-excel';
    case PNG = 'image/png';
    case HTML = 'text/html';
    case XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    case ZIP = 'application/zip';
    case PDF = 'application/pdf';
    case TEXT = 'text/plain';
    case IMAGE = 'image/*';
    case ANY = '*/*';

    public function extension(): string
    {
        return match ($this) {
            self::JSON => 'json',
            self::XML => 'xml',
            self::XLS => 'xls',
            self::PNG => 'png',
            self::HTML => 'html',
            self::XLSX => 'xlsx',
            self::ZIP => 'zip',
            self::PDF => 'pdf',
            self::TEXT => 'txt',
            // No single extension for a wildcard.
            self::IMAGE, self::ANY => '',
        };
    }
}
