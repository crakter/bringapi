<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * Lead time of a service (`ExpectedDeliveryType`), or one of its
 * alternative delivery dates (`AlternativeDeliveryDateType`).
 *
 * Bring sends dates as year/month/day(/hour/minute) parts without a time
 * zone; they are read as Norwegian time (Europe/Oslo). The formatted
 * strings are Bring's own, dd.MM.yyyy (HH:mm).
 */
final class ExpectedDelivery
{
    /**
     * @param list<array{start: string, end: string}> $timeSlots                delivery windows on the expected day, as HH:MM
     * @param list<ExpectedDelivery>                  $alternativeDeliveryDates other dates the recipient can get it (numberOfAlternativeDeliveryDates)
     * @param \DateTimeImmutable|null                 $shippingDate             for an alternative date: the day it must be shipped
     * @param array<mixed, mixed>                     $raw
     */
    public function __construct(
        public readonly ?int $workingDays,
        public readonly ?string $userMessage,
        public readonly ?string $formattedExpectedDeliveryDate,
        public readonly ?\DateTimeImmutable $expectedDeliveryDate,
        public readonly array $timeSlots,
        public readonly array $alternativeDeliveryDates,
        public readonly ?\DateTimeImmutable $shippingDate,
        public readonly ?string $formattedEarliestPickupDate,
        public readonly ?\DateTimeImmutable $earliestPickupDate,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $date = \is_array($a['expectedDeliveryDate'] ?? null) ? $a['expectedDeliveryDate'] : [];

        return new self(
            workingDays: Field::int($a['workingDays'] ?? null),
            userMessage: Field::string($a['userMessage'] ?? null),
            formattedExpectedDeliveryDate: Field::string($a['formattedExpectedDeliveryDate'] ?? null),
            expectedDeliveryDate: self::date($date),
            timeSlots: Field::list($date['timeSlots'] ?? null, self::timeSlot(...)),
            alternativeDeliveryDates: Field::list($a['alternativeDeliveryDates'] ?? null, self::fromArray(...)),
            shippingDate: self::date($a['shippingDate'] ?? null),
            formattedEarliestPickupDate: Field::string($a['formattedEarliestPickupDate'] ?? null),
            earliestPickupDate: self::date($a['earliestPickupDate'] ?? null),
            raw: $a,
        );
    }

    public static function fromMixed(mixed $a): ?self
    {
        return \is_array($a) ? self::fromArray($a) : null;
    }

    /** A {year, month, day, hour?, minute?} object as a date in Norwegian time. */
    private static function date(mixed $parts): ?\DateTimeImmutable
    {
        if (!\is_array($parts)) {
            return null;
        }
        $year = Field::int($parts['year'] ?? null);
        $month = Field::int($parts['month'] ?? null);
        $day = Field::int($parts['day'] ?? null);
        if ($year === null || $month === null || $day === null) {
            return null;
        }

        return (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Oslo')))
            ->setDate($year, $month, $day)
            ->setTime(Field::int($parts['hour'] ?? null) ?? 0, Field::int($parts['minute'] ?? null) ?? 0);
    }

    /**
     * @param array<mixed, mixed> $slot
     *
     * @return array{start: string, end: string}
     */
    private static function timeSlot(array $slot): array
    {
        return ['start' => self::time($slot['startTime'] ?? null), 'end' => self::time($slot['endTime'] ?? null)];
    }

    private static function time(mixed $t): string
    {
        $t = \is_array($t) ? $t : [];

        return sprintf('%02d:%02d', Field::int($t['hour'] ?? null) ?? 0, Field::int($t['minute'] ?? null) ?? 0);
    }
}
