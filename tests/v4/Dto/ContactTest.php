<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Dto;

use Bring\Api\Dto\Contact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Contact::class)]
final class ContactTest extends TestCase
{
    public function testSerialisesTheSpecFields(): void
    {
        self::assertSame(
            ['name' => 'Demo Recipient Contact', 'email' => 'demo@online.no', 'phoneNumber' => '+4791234567'],
            (new Contact('Demo Recipient Contact', 'demo@online.no', '+4791234567'))->toArray(),
        );
    }

    public function testMobileNumberIsSentAsPhoneNumber(): void
    {
        self::assertSame(['phoneNumber' => '+4791234567'], (new Contact(mobileNumber: '+4791234567'))->toArray());
    }

    public function testMobileNumberNeverOverridesPhoneNumberOrIsSentOnItsOwnKey(): void
    {
        $a = (new Contact(phoneNumber: '+4712345678', mobileNumber: '+4791234567'))->toArray();

        self::assertSame(['phoneNumber' => '+4712345678'], $a);
    }
}
