<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Dto;

use Bring\Api\Dto\Dimensions;
use Bring\Api\Dto\Package;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Package::class)]
final class PackageTest extends TestCase
{
    public function testDecimalWeightIsKept(): void
    {
        // "Pakke hjem i postkassen" example: "weightInKg": 1.1
        $json = json_encode((new Package(weightInKg: 1.1, goodsDescription: 'Testing equipment'))->toArray(), JSON_THROW_ON_ERROR);

        self::assertSame('{"weightInKg":1.1,"goodsDescription":"Testing equipment"}', $json);
    }

    public function testIntegerWeightStaysAnInteger(): void
    {
        self::assertSame(['weightInKg' => 2], (new Package(weightInKg: 2))->toArray());
    }

    public function testInternationalFreightForwardingPalletExample(): void
    {
        $package = new Package(
            weightInKg: 300,
            dimensions: new Dimensions(lengthInCm: 120, widthInCm: 80, heightInCm: 140),
            goodsDescription: 'Spare parts',
            volumeInDm3: 1344,
            packageType: 'pallet',
            numberOfItems: 2,
            isStackable: false,
            loadMeters: 0.4,
        );

        self::assertEquals([
            'dimensions' => ['lengthInCm' => 120, 'widthInCm' => 80, 'heightInCm' => 140],
            'weightInKg' => 300,
            'goodsDescription' => 'Spare parts',
            'numberOfItems' => 2,
            'isStackable' => false,
            'volumeInDm3' => 1344,
            'packageType' => 'pallet',
            'loadMeters' => 0.4,
        ], $package->toArray());
    }

    public function testCargoNorwayExample(): void
    {
        $package = new Package(weightInKg: 50, correlationId: '123', volumeInDm3: 2, numberOfPallets: 2, loadMeters: 1);

        self::assertEquals(
            ['correlationId' => '123', 'weightInKg' => 50, 'volumeInDm3' => 2, 'numberOfPallets' => 2, 'loadMeters' => 1],
            $package->toArray(),
        );
    }

    public function testSupplyBaseAndConsolidationFields(): void
    {
        $a = (new Package(weightInKg: 1.1, containerId: '123', consolidatedPalletId: 'PALLET-1'))->toArray();

        self::assertSame('123', $a['containerId']);
        self::assertSame('PALLET-1', $a['consolidatedPalletId']);
    }
}
