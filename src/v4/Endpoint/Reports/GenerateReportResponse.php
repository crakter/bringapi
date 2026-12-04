<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

/**
 * The 202 Accepted answer to a "generate a report" call.
 *
 * Bring's body only carries the status URL, e.g.
 * `{"statusUrl": "https://www.mybring.com/reports/api/report/db285042-.../status/"}`;
 * the report ID that the status and get-report calls need is taken from it.
 */
final class GenerateReportResponse
{
    public function __construct(
        public readonly ?string $reportId,
        public readonly ?string $statusUrl,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $statusUrl = isset($decoded['statusUrl']) && is_scalar($decoded['statusUrl'])
            ? (string) $decoded['statusUrl']
            : null;

        $reportId = isset($decoded['reportId']) && is_scalar($decoded['reportId'])
            ? (string) $decoded['reportId']
            : self::reportIdFromStatusUrl($statusUrl);

        return new self(
            reportId: $reportId,
            statusUrl: $statusUrl,
            raw: $decoded,
        );
    }

    /**
     * Extracts `{reportId}` from `.../api/report/{reportId}/status[/|.json|.xml]`.
     */
    public static function reportIdFromStatusUrl(?string $statusUrl): ?string
    {
        if ($statusUrl === null || $statusUrl === '') {
            return null;
        }
        $path = parse_url($statusUrl, PHP_URL_PATH);
        if (!is_string($path) || preg_match('#/report/([^/]+)/status(?:[./]|$)#', $path, $m) !== 1) {
            return null;
        }

        return rawurldecode($m[1]);
    }
}
