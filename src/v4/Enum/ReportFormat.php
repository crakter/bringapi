<?php

declare(strict_types=1);

namespace Bring\Api\Enum;

/**
 * File formats of a generated report ("Get report",
 * GET https://www.mybring.com/reports/api/report/{reportId}).
 *
 * Bring documents XML, Excel (.xlsx) and CSV delivered as a ZIP archive.
 */
enum ReportFormat: string
{
    case XML = 'xml';
    case XLSX = 'xlsx';
    /** CSV, delivered by Bring as a ZIP archive. */
    case CSV = 'csv';

    /**
     * @deprecated Not a documented report format; Bring delivers reports as
     *             XML, XLSX or CSV (ZIP). Use {@see ReportFormat::XML}.
     */
    case JSON = 'json';

    /**
     * @deprecated Not a documented report format; Bring delivers reports as
     *             XML, XLSX or CSV (ZIP). Use {@see ReportFormat::XML}.
     */
    case HTML = 'html';

    /**
     * @deprecated Bring now serves Excel reports as .xlsx only; this case
     *             downloads the .xlsx file. Use {@see ReportFormat::XLSX}.
     */
    case XLS = 'xls';

    /** URL suffix of the format-specific "Get report" route, e.g. `.../report/{id}.xlsx`. */
    public function extension(): string
    {
        return match ($this) {
            self::XLS, self::XLSX => 'xlsx',
            default => $this->value,
        };
    }

    /** Value Bring expects in the Accept header for this format. */
    public function mimeType(): string
    {
        return match ($this) {
            self::XML => 'application/xml',
            self::XLS, self::XLSX => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::CSV => 'application/zip',
            self::JSON => 'application/json',
            self::HTML => 'text/html',
        };
    }
}
