<?php

declare(strict_types=1);

/*
 * This file is part of the BringApi package.
 *
 * (c) Martin Madsen <crakter@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Crakter\BringApi\DefaultData;

use Crakter\BringApi\Exception\InputValueNotAllowedException;
use PHPUnit\Framework\TestCase;

class ProductsTest extends TestCase
{
    public function testHasConstant(): void
    {
        $this->assertTrue(Products::has('BPAKKE_DOR_DOR'), 'Test has trait on class');
        $this->assertTrue(Products::has('BPAKKE_DOR-DOR'), 'Test has trait on class');
    }

    public function testHasNotConstant(): void
    {
        $this->assertFalse(Products::has('BPAKKE_DORDOR'), 'Test has trait on class');
    }

    public function testGetConstantException(): void
    {
        $this->expectException(InputValueNotAllowedException::class);
        Products::get('BPAKKE_DORDOR');
    }

    /**
     * Services page: 5100 "Business groupage", 5300 "Business partload",
     * 9100 "Return business groupage" (Norway domestic).
     */
    public function testCargoCodes(): void
    {
        $this->assertSame(5100, Products::BUSINESS_GROUPAGE);
        $this->assertSame(5300, Products::BUSINESS_PARTLOAD);
        $this->assertSame(9100, Products::RETUR_STYKKGODS_FRA_BEDRIFT);
    }
}
