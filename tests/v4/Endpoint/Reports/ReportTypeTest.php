<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Reports;

use Bring\Api\Endpoint\Reports\ReportType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReportType::class)]
final class ReportTypeTest extends TestCase
{
    /** @param list<string> $expected */
    #[DataProvider('provideAnnouncedReplacements')]
    public function testAnnouncedReplacements(string $retiring, array $expected): void
    {
        self::assertTrue(ReportType::isRetiring($retiring));
        self::assertSame($expected, ReportType::replacementsFor($retiring));
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function provideAnnouncedReplacements(): iterable
    {
        yield 'domestic only' => ['PARCELS-LAST_STATUS', ['PARCELS_COMPLETE_STATUS']];
        yield 'international only' => ['PARCELS-INTERNATIONAL-LAST_STATUS', ['PARCELS_INTERNATIONAL_COMPLETE_STATUS']];
        yield 'in both lists' => ['PARCELS-DELIVERED', ['PARCELS_COMPLETE_STATUS', 'PARCELS_INTERNATIONAL_COMPLETE_STATUS']];
        yield 'cargo, May 2027' => ['CARGO-DELIVERED_TO_RECIPIENT_WITH_PRICE', ['CARGO_FINAL_FREIGHT_CALCULATION']];
        yield 'emissions' => ['CARGO-ENVIRONMENT_REPORT_PER_MONTH', ['CARGO_EMISSIONS_PER_MONTH']];
    }

    public function testCurrentIdsHaveNoReplacement(): void
    {
        self::assertFalse(ReportType::isRetiring(ReportType::PARCELS_COMPLETE_STATUS));
        self::assertSame([], ReportType::replacementsFor('PARCELS-FREIGHT_STATISTICS_SUMMED'));
    }
}
