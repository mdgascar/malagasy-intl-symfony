<?php

declare(strict_types=1);

namespace Mdgascar\MdgUtilsBundle\Twig;

use Mdgascar\MdgUtils\Ariary\Ariary;
use Mdgascar\MdgUtils\Date\DateStyle;
use Mdgascar\MdgUtils\Date\MalagasyDate;
use Mdgascar\MdgUtils\Date\MalagasyDateTime;
use Mdgascar\MdgUtils\Date\MalagasyTime;
use Mdgascar\MdgUtils\Phone\PhoneNumber;
use Mdgascar\MdgUtils\Phone\PhoneNumberFormat;
use Mdgascar\MdgUtils\Words\NumberSystem;
use Mdgascar\MdgUtils\Words\NumberWords;
use Mdgascar\MdgUtilsBundle\AriaryOptions;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * The `ariary`, `mg_phone`, `mg_spell` and `mg_date` filters. Each takes the typed value or
 * the raw one an app usually has at hand, and prints `''` for `null`.
 *
 * Invalid input throws `MdgUtilsException`, like the core: a wrong value in a template is a
 * bug to see, not text to hide.
 */
final class MdgUtilsExtension extends AbstractExtension
{
    private const string NOTHING = '';

    public function __construct(
        private readonly AriaryOptions $ariary,
    ) {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('ariary', $this->ariary(...)),
            new TwigFilter('mg_phone', $this->phone(...)),
            new TwigFilter('mg_spell', $this->spell(...)),
            new TwigFilter('mg_ordinal', $this->ordinal(...)),
            new TwigFilter('mg_date', $this->date(...)),
            new TwigFilter('mg_time', $this->time(...)),
            new TwigFilter('mg_datetime', $this->dateTime(...)),
        ];
    }

    /**
     * `{{ order.total|ariary }}` prints `Ar 1 500` with the default config.
     */
    public function ariary(Ariary|int|float|null $amount): string
    {
        return $amount === null ? self::NOTHING : $this->ariary->format($this->ariary->read($amount));
    }

    /**
     * `{{ user.phone|mg_phone }}` prints `034 12 345 67`; `|mg_phone('international')` prints
     * `+261 34 12 345 67`.
     */
    public function phone(PhoneNumber|string|null $phone, PhoneNumberFormat|string $format = PhoneNumberFormat::National): string
    {
        if ($phone === null) {
            return self::NOTHING;
        }
        $format = \is_string($format) ? PhoneNumberFormat::from($format) : $format;

        return ($phone instanceof PhoneNumber ? $phone : PhoneNumber::parse($phone))->format($format);
    }

    /**
     * `{{ 21|mg_spell }}` prints `iraika amby roapolo`; `{{ 30000000|mg_spell('traditional') }}`
     * prints `telo safatsiroa`, one name per power of ten. Decimal text is read exactly:
     * `{{ '2000000000000000.9'|mg_spell }}`.
     */
    public function spell(int|float|string|null $number, NumberSystem|string $system = NumberSystem::Standard): string
    {
        $system = \is_string($system) ? NumberSystem::from($system) : $system;

        return $number === null ? self::NOTHING : NumberWords::spell($number, $system);
    }

    /**
     * `{{ 3|mg_ordinal }}` prints `fahatelo`; `{{ 1|mg_ordinal }}` prints `voalohany`.
     */
    public function ordinal(int|string|null $number, NumberSystem|string $system = NumberSystem::Standard): string
    {
        $system = \is_string($system) ? NumberSystem::from($system) : $system;

        return $number === null ? self::NOTHING : NumberWords::spellOrdinal($number, $system);
    }

    /**
     * `{{ order.createdAt|mg_date }}` prints `27 Novambra 2026`; `|mg_date('numeric')` prints
     * `27/11/2026`. Text must be an ISO date such as `2026-11-27`.
     */
    public function date(\DateTimeInterface|string|null $date, DateStyle|string $style = DateStyle::DEFAULT): string
    {
        $style = \is_string($style) ? DateStyle::from($style) : $style;

        return match (true) {
            $date === null => self::NOTHING,
            $date instanceof \DateTimeInterface => MalagasyDate::fromDateTime($date)->format($style),
            default => MalagasyDate::fromString($date)->format($style),
        };
    }

    /**
     * `{{ order.createdAt|mg_time }}` prints `amin'ny roa sy sasany tolakandro`. Text must be a
     * time such as `14:30`.
     */
    public function time(\DateTimeInterface|string|null $time): string
    {
        return match (true) {
            $time === null => self::NOTHING,
            $time instanceof \DateTimeInterface => MalagasyTime::fromDateTime($time)->spell(),
            default => MalagasyTime::fromString($time)->spell(),
        };
    }

    /**
     * `{{ order.createdAt|mg_datetime }}` prints `23 Novambra 2026 amin'ny roa sy sasany tolakandro`;
     * `|mg_datetime('full')` adds the weekday. Text must be such as `2026-11-23T14:30`.
     */
    public function dateTime(\DateTimeInterface|string|null $dateTime, DateStyle|string $style = DateStyle::DEFAULT): string
    {
        $style = \is_string($style) ? DateStyle::from($style) : $style;

        return match (true) {
            $dateTime === null => self::NOTHING,
            $dateTime instanceof \DateTimeInterface => MalagasyDateTime::fromDateTime($dateTime)->spell($style),
            default => MalagasyDateTime::fromString($dateTime)->spell($style),
        };
    }
}
