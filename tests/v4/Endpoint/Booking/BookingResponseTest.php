<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Booking;

use Bring\Api\Endpoint\Booking\BookedConsignment;
use Bring\Api\Endpoint\Booking\BookingResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BookingResponse::class)]
#[CoversClass(BookedConsignment::class)]
final class BookingResponseTest extends TestCase
{
    /** The "Booking Response" example of Bring's Booking API OpenAPI document. */
    private const SPEC_EXAMPLE = <<<'JSON'
        {
          "consignments": [
            {
              "confirmation": {
                "consignmentNumber": "70438101263797410",
                "links": {
                  "labels": "http://www.bring.no/label.pdf",
                  "tracking": "https://sporing.posten.no/sporing/70438101263797410"
                },
                "dateAndTimes": {
                  "expectedDelivery": "2022-06-28T22:00:00.000Z"
                },
                "packages": [
                  {
                    "packageNumber": "1234"
                  }
                ]
              }
            }
          ]
        }
        JSON;

    public function testParsesTheSpecExample(): void
    {
        $resp = BookingResponse::fromArray(self::decode(self::SPEC_EXAMPLE));

        self::assertCount(1, $resp->consignments);
        $c = $resp->consignments[0];
        self::assertTrue($c->isSuccessful());
        self::assertSame('70438101263797410', $c->confirmation);
        self::assertSame('70438101263797410', $c->consignmentNumber());
        self::assertSame('http://www.bring.no/label.pdf', $c->labelUrl);
        self::assertSame('http://www.bring.no/label.pdf', $c->pdfUrl);
        self::assertSame('https://sporing.posten.no/sporing/70438101263797410', $c->trackingUrl());
        self::assertSame(['1234'], $c->packageNumbers);
        self::assertSame('1234', $c->packages[0]->packageNumber);
        self::assertNotNull($c->dateAndTimes);
        self::assertSame('2022-06-28T22:00:00+00:00', $c->dateAndTimes->expectedDelivery?->format(\DATE_ATOM));
        self::assertNull($c->returnLinks);
        self::assertSame([], $c->errors);
    }

    public function testParsesEveryDocumentedConfirmationField(): void
    {
        // Field names exactly as in the spec's DtoConfirmation, DtoLinks,
        // DtoLabels, DtoDateAndTimes, ResponseDtoPackage and
        // DtoProductSpecificData schemas.
        $resp = BookingResponse::fromArray(self::decode(<<<'JSON'
            {
              "consignments": [
                {
                  "correlationId": "INTERNAL-123456",
                  "confirmation": {
                    "id": 42,
                    "consignmentNumber": "70438101263797410",
                    "returnConsignmentNumber": "70438101263797427",
                    "productSpecificData": {"upsShipmentNumber": "1Z999", "upsTrackingNumber": "1Z999AA1"},
                    "labels": {"link": "https://api.bring.com/labels/1.pdf", "base64": "JVBERi0="},
                    "links": {
                      "labels": "https://api.bring.com/labels/1.pdf",
                      "labelArchiveUrl": "https://api.bring.com/labels/archive/1",
                      "waybill": "https://api.bring.com/waybill/1.pdf",
                      "tracking": "https://tracking.bring.com/tracking/70438101263797410"
                    },
                    "returnLinks": {
                      "labels": "https://api.bring.com/labels/return-1.pdf",
                      "tracking": "https://tracking.bring.com/tracking/70438101263797427"
                    },
                    "dateAndTimes": {
                      "earliestPickup": "2026-12-07T08:00:00.000+01:00",
                      "expectedDelivery": "2026-12-08T16:00:00.000+01:00",
                      "expectedDeliveryWindow": {"startDateTime": "2026-12-08T08:00:00.000+01:00", "endDateTime": "2026-12-08T16:00:00.000+01:00"},
                      "expectedPickupWindow": {"startDateTime": "2026-12-07T08:00:00.000+01:00", "endDateTime": "2026-12-07T16:00:00.000+01:00"}
                    },
                    "packages": [
                      {"packageNumber": "370438101263797417", "correlationId": "PKG-1", "labelFreeCode": "ABC123", "qrCodeLink": "https://api.bring.com/qr/1.png"}
                    ]
                  }
                }
              ]
            }
            JSON));

        $c = $resp->consignments[0];
        self::assertSame(42, $c->id);
        self::assertSame('INTERNAL-123456', $c->correlationId);
        self::assertSame('70438101263797427', $c->returnConsignmentNumber);
        self::assertSame(['upsShipmentNumber' => '1Z999', 'upsTrackingNumber' => '1Z999AA1'], $c->productSpecificData);
        self::assertNotNull($c->labels);
        self::assertNotNull($c->links);
        self::assertNotNull($c->returnLinks);
        self::assertNotNull($c->dateAndTimes);
        self::assertSame('JVBERi0=', $c->labels->base64);
        self::assertSame('https://api.bring.com/labels/1.pdf', $c->labels->link);
        self::assertSame('https://api.bring.com/labels/archive/1', $c->links->labelArchiveUrl);
        self::assertSame('https://api.bring.com/waybill/1.pdf', $c->links->waybill);
        self::assertSame('https://api.bring.com/labels/return-1.pdf', $c->returnLinks->labels);
        self::assertSame('2026-12-07T08:00:00+01:00', $c->dateAndTimes->earliestPickup?->format(\DATE_ATOM));
        self::assertSame('2026-12-08T08:00:00+01:00', $c->dateAndTimes->expectedDeliveryWindow?->start->format(\DATE_ATOM));
        self::assertSame('2026-12-07T16:00:00+01:00', $c->dateAndTimes->expectedPickupWindow?->end->format(\DATE_ATOM));
        $p = $c->packages[0];
        self::assertSame('370438101263797417', $p->packageNumber);
        self::assertSame('PKG-1', $p->correlationId);
        self::assertSame('ABC123', $p->labelFreeCode);
        self::assertSame('https://api.bring.com/qr/1.png', $p->qrCodeLink);
    }

    public function testLabelUrlFallsBackToLabelsLink(): void
    {
        $resp = BookingResponse::fromArray(self::decode(
            '{"consignments":[{"confirmation":{"consignmentNumber":"1","labels":{"link":"https://example.com/l.pdf"},"packages":[]}}]}',
        ));

        self::assertSame('https://example.com/l.pdf', $resp->consignments[0]->labelUrl);
    }

    public function testParsesConsignmentErrors(): void
    {
        // DtoError shape; message from the spec's error list (BOOK-INPUT-005).
        $resp = BookingResponse::fromArray(self::decode(<<<'JSON'
            {"consignments":[{"correlationId":"A1","errors":[{"uniqueId":"a34915f5","code":"BOOK-INPUT-005",
              "messages":[{"lang":"no","message":"Flere sendinger"},{"lang":"en","message":"Multiple consignments in one booking is not supported"}],
              "consignmentCorrelationId":"A1"}]}]}
            JSON));

        $c = $resp->consignments[0];
        self::assertFalse($c->isSuccessful());
        self::assertNull($c->confirmation);
        self::assertCount(1, $c->errors);
        self::assertSame('BOOK-INPUT-005', $c->errors[0]->code);
        self::assertSame('a34915f5', $c->errors[0]->uniqueId);
        self::assertSame('A1', $c->errors[0]->consignmentCorrelationId);
        self::assertSame('Multiple consignments in one booking is not supported', $c->errors[0]->message());
    }

    /** @return array<mixed, mixed> */
    private static function decode(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
