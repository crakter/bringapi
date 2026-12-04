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

namespace Crakter\BringApi\Entity;

use Crakter\BringApi\DefaultData\ValidateParameters;
use Crakter\BringApi\Exception\ApiEntityNotCorrectException;
use PHPUnit\Framework\TestCase;

class EntityTest extends TestCase
{
    private $class;

    public function setUp(): void
    {
        $this->class = new EntityTesting();
    }

    public function testGetValidationParameters(): void
    {
        $this->class->setRequiredParameters(['name']);
        $this->assertSame($this->class->getValidateParameters(), ['name' => ValidateParameters::NOT_NULL]);
    }

    public function testSetRequiredParameters(): void
    {
        $this->class->setRequiredParameters(['name']);
        $this->assertSame($this->class->getValidateParameters(), ['name' => ValidateParameters::NOT_NULL]);
    }

    public function testCheckValuesException(): void
    {
        $this->expectException(ApiEntityNotCorrectException::class);
        $this->class->setRequiredParameters(['name']);
        $this->class->toArray();
    }

    public function testCheckValues(): void
    {
        $this->class->setQ('testing');
        $this->assertArrayHasKey('q', $this->class->toArray());
    }

    public function testToArray(): void
    {
        $this->class->setQ('testing');
        $this->assertSame($this->class->toArray(), ['q' => 'testing']);
    }

    public function testToXml(): void
    {
        $this->class->setQ('testing');
        $this->class->setP(['test' => 'x']);
        $this->assertSame(str_replace(["\r", "\n", '  '], '', $this->class->toXml()), '<?xml version="1.0"?><Entity><q>testing</q><p><test>x</test></p></Entity>');
    }

    public function testSet(): void
    {
        $this->class->set(['q' => 'testing']);
        $this->assertSame($this->class->toArray(), ['q' => 'testing']);
    }

    public function testAutomaticSet(): void
    {
        $this->class->q = 'testing';
        $this->assertSame($this->class->toArray(), ['q' => 'testing']);
    }

    public function testAutomaticGet(): void
    {
        $this->class->q = 'testing';
        $this->assertSame('testing', $this->class->q);
    }

    public function testAutomaticCallGet(): void
    {
        $this->class->q = 'testing';
        $this->assertSame('testing', $this->class->getQ());
    }

    public function testAutomaticCallSet(): void
    {
        $this->class->setQ('testing');
        $this->assertSame('testing', $this->class->getQ());
    }

    /**
     * Entities keep arbitrary request fields as properties; PHP >= 8.2 must not
     * flag that as a deprecated dynamic property.
     */
    public function testDynamicPropertiesRaiseNoDeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;

            return true;
        }, E_DEPRECATED);
        try {
            (new TrackingEntity())->setCallback('cb');
            (new ReportsEntity())->setCustomerSpecificParameter('x');
            (new EntityTesting())->set(['dynamic' => 'value']);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
    }
}

class EntityTesting extends ApiEntityBase implements ApiEntityInterface
{
    public $q;
}
