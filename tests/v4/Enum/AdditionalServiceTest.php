<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Enum;

use Bring\Api\Enum\AdditionalService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AdditionalService::class)]
final class AdditionalServiceTest extends TestCase
{
    /**
     * "API request codes" from https://developer.bring.com/api/services/.
     *
     * @return iterable<string, array{AdditionalService, string, string}>
     */
    public static function codes(): iterable
    {
        yield 'eVarsling' => [AdditionalService::EVARSLING, '2084', '2084'];
        yield 'cash on delivery' => [AdditionalService::POSTOPPKRAV, '1000', '1000'];
        yield 'social check' => [AdditionalService::SOCIAL_CONTROL, '1082', '1082'];
        yield 'signature required' => [AdditionalService::SIGNATURE_REQUIRED, '1280', '1280'];
        yield 'delivery indoors' => [AdditionalService::INDOOR_DELIVERY, '0039', '0039'];
        yield 'unattended delivery with photo' => [AdditionalService::UNATTENDED_DELIVERY_WITH_PHOTO, '0041', '0041'];
        yield 'customized installation' => [AdditionalService::CUSTOMIZED_INSTALLATION, '1125', 'CUSTOM_INSTALLATION'];
        yield 'recycle white goods' => [AdditionalService::RECYCLE_WHITE_GOODS, '1123', 'RECYCLE'];
        yield 'standard installation' => [AdditionalService::STANDARD_INSTALLATION, '1124', 'STANDARD_INSTALLATION'];
        yield 'swap' => [AdditionalService::SWAP, '1122', 'SWAP'];
        yield 'unwrapping' => [AdditionalService::UNWRAPPING, '1139', 'UNWRAP'];
        yield 'supply base express' => [AdditionalService::OX_EXPRESS, 'OX_EXPRESS', 'OX_EXPRESS'];
    }

    #[DataProvider('codes')]
    public function testCodesAreTheDocumentedOnes(AdditionalService $service, string $booking, string $shippingGuide): void
    {
        self::assertSame($booking, $service->value);
        self::assertSame($booking, $service->bookingCode());
        self::assertSame($shippingGuide, $service->shippingGuideCode());
    }

    public function testEveryCurrentServiceIsAFourDigitCodeOrADocumentedWord(): void
    {
        $deprecated = ['INSURANCE', 'OPPDAGT', 'FRAGTBREVS_KOPI', 'DELIVERY_ON_FLOOR', 'SIMPLIFIED_DELIVERY', 'FLEX_DELIVERY', 'PICK_UP_AT_TERMINAL', 'INCLUDED_HANDLING_ADR'];
        foreach (AdditionalService::cases() as $service) {
            if (\in_array($service->name, $deprecated, true) || $service === AdditionalService::OX_EXPRESS) {
                continue;
            }
            self::assertMatchesRegularExpression('/^\d{4}$/', $service->value, $service->name);
        }
    }
}
