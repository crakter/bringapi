<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Enum\ReportFormat;

/**
 * Answer of "Check the status of a report".
 *
 * Bring documents three statuses: `NOT_DONE` while the report is being
 * generated, `FAILED`, and `DONE`, which also carries one download URL per
 * format:
 *
 *   {"status": "DONE",
 *    "csvUrl": ".../reports/api/report/{reportId}.csv",
 *    "xlsUrl": ".../reports/api/report/{reportId}.xlsx",
 *    "xmlUrl": ".../reports/api/report/{reportId}.xml"}
 */
final class ReportStatusResponse
{
    public const STATUS_DONE = 'DONE';
    public const STATUS_NOT_DONE = 'NOT_DONE';
    public const STATUS_FAILED = 'FAILED';

    public function __construct(
        public readonly string $status,
        /**
         * @deprecated Bring has no `downloadUrl` field; this holds xmlUrl, else
         *             xlsUrl. Use {@see $xmlUrl}, {@see $xlsUrl} or {@see $csvUrl}.
         */
        public readonly ?string $downloadUrl,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /** The finished report as XML (`DONE` only). */
        public readonly ?string $xmlUrl = null,
        /** The finished report as Excel .xlsx (`DONE` only). */
        public readonly ?string $xlsUrl = null,
        /** The finished report as CSV in a ZIP archive (`DONE` only). */
        public readonly ?string $csvUrl = null,
    ) {
    }

    /**
     * True once Bring has finished generating the report (`DONE`).
     *
     * The earlier `COMPLETED`/`READY` check never matched a real response, so
     * every polled report looked perpetually unfinished.
     */
    public function isReady(): bool
    {
        return strtoupper($this->status) === self::STATUS_DONE;
    }

    /** True if Bring gave up generating the report (`FAILED`); polling further is pointless. */
    public function isFailed(): bool
    {
        return strtoupper($this->status) === self::STATUS_FAILED;
    }

    /** True while the report is still being generated (`NOT_DONE`). */
    public function isPending(): bool
    {
        return strtoupper($this->status) === self::STATUS_NOT_DONE;
    }

    /** The download URL Bring returned for $format, or null if there is none. */
    public function urlFor(ReportFormat $format): ?string
    {
        return match ($format) {
            ReportFormat::XML => $this->xmlUrl,
            ReportFormat::XLS, ReportFormat::XLSX => $this->xlsUrl,
            ReportFormat::CSV => $this->csvUrl,
            ReportFormat::JSON, ReportFormat::HTML => null,
        };
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $xmlUrl = self::stringOrNull($decoded['xmlUrl'] ?? null);
        $xlsUrl = self::stringOrNull($decoded['xlsUrl'] ?? null);

        return new self(
            status: self::stringOrNull($decoded['status'] ?? null) ?? '',
            downloadUrl: self::stringOrNull($decoded['downloadUrl'] ?? null) ?? $xmlUrl ?? $xlsUrl,
            raw: $decoded,
            xmlUrl: $xmlUrl,
            xlsUrl: $xlsUrl,
            csvUrl: self::stringOrNull($decoded['csvUrl'] ?? null),
        );
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }
}
