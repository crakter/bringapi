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

use PHPUnit\Framework\TestCase;

class OrderPickupsEntityTest extends TestCase
{
    public function testSetPickupDate(): void
    {
        $entity = (new OrderPickupsEntity())->setPickupDate(new \DateTime('2024-05-27 14:35:09'));

        $this->assertSame('2024-05-27', $entity->toArray()['pickupDate']);
    }

    /**
     * Minutes must come from the time, not the month ('m' is the month in date()).
     */
    public function testSetPickupIsReadyAtTimeUsesMinutes(): void
    {
        $entity = (new OrderPickupsEntity())->setPickupIsReadyAtTime(new \DateTime('2024-05-27 14:35:09'));

        $this->assertSame('14:35:09', $entity->toArray()['pickupIsReadyAtTime']);
    }
}
