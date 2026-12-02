<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Twig;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * The `ariary`, `mg_phone`, `mg_spell`, `mg_ordinal`, `mg_date`, `mg_time` and `mg_datetime`
 * filters. Each takes the typed value or the raw one an app usually has at hand, and prints `''`
 * for `null`. Format, system and style arguments are the typed enum or its value as text
 * (`'international'`); an unknown text throws `ValueError`.
 *
 * Invalid input throws `MalagasyIntlException`, like the core: a wrong value in a template is a
 * bug to see, not text to hide.
 */
final class MalagasyIntlTwigExtension extends AbstractExtension
{
    private const string NOTHING = '';

    public function __construct(
        private readonly AriaryFormatSettings $ariary,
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
            new TwigFilter('mg_phone_input', $this->phoneInput(...)),
            new TwigFilter('mg_amount_input', $this->amountInput(...)),
        ];
    }

    /**
     * `{{ order.total|ariary }}` prints `1 500 Ar` with the default config.
     */
    public function ariary(Ariary|int|float|null $amount): string
    {
        return $amount === null ? self::NOTHING : $this->ariary->format($this->ariary->parse($amount));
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
        $phoneNumber = $phone instanceof PhoneNumber ? $phone : PhoneNumber::parse($phone);

        return $phoneNumber->format(self::choice(PhoneNumberFormat::class, $format));
    }

    /**
     * `{{ 21|mg_spell }}` prints `iraika amby roapolo`; `{{ 30000000|mg_spell('traditional') }}`
     * prints `telo safatsiroa`, one name per power of ten. Decimal text is read exactly:
     * `{{ '2000000000000000.9'|mg_spell }}`.
     */
    public function spell(int|float|string|null $number, NumberSystem|string $system = NumberSystem::Standard): string
    {
        $numberSystem = self::choice(NumberSystem::class, $system);

        return $number === null ? self::NOTHING : NumberWords::spell($number, $numberSystem);
    }

    /**
     * `{{ 3|mg_ordinal }}` prints `fahatelo`; `{{ 1|mg_ordinal }}` prints `voalohany`.
     */
    public function ordinal(int|string|null $number, NumberSystem|string $system = NumberSystem::Standard): string
    {
        $numberSystem = self::choice(NumberSystem::class, $system);

        return $number === null ? self::NOTHING : NumberWords::spellOrdinal($number, $numberSystem);
    }

    /**
     * `{{ order.createdAt|mg_date }}` prints `27 Novambra 2026`; `|mg_date('numeric')` prints
     * `27/11/2026`. Text must be an ISO date such as `2026-11-27`.
     */
    public function date(\DateTimeInterface|string|null $date, DateStyle|string $style = DateStyle::DEFAULT): string
    {
        $dateStyle = self::choice(DateStyle::class, $style);

        return match (true) {
            $date === null => self::NOTHING,
            $date instanceof \DateTimeInterface => MalagasyDate::fromDateTime($date)->format($dateStyle),
            default => MalagasyDate::fromString($date)->format($dateStyle),
        };
    }

    /**
     * `{{ order.createdAt|mg_time }}` prints
     * `amin'ny roa ora sy telopolo minitra tolakandro`. Text must be a time such as `14:30`.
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
     * `{{ order.createdAt|mg_datetime }}` prints
     * `23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro`; `|mg_datetime('full')` adds
     * the weekday. Text must be such as `2026-11-23T14:30`.
     */
    public function dateTime(\DateTimeInterface|string|null $dateTime, DateStyle|string $style = DateStyle::DEFAULT): string
    {
        $dateStyle = self::choice(DateStyle::class, $style);

        return match (true) {
            $dateTime === null => self::NOTHING,
            $dateTime instanceof \DateTimeInterface => MalagasyDateTime::fromDateTime($dateTime)->spell($dateStyle),
            default => MalagasyDateTime::fromString($dateTime)->spell($dateStyle),
        };
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     * @param T|string $value
     *
     * @return T
     */
    private static function choice(string $enum, \BackedEnum|string $value): \BackedEnum
    {
        return \is_string($value) ? $enum::from($value) : $value;
    }

    /**
     * `{{ form.phone|mg_phone_input }}` prints a phone field as typed, grouped like a number:
     * `034 12 34`.
     */
    public function phoneInput(?string $text): string
    {
        return $text === null ? self::NOTHING : PhoneNumber::formatInput($text);
    }

    /**
     * `{{ form.total|mg_amount_input }}` prints an amount field as typed, grouped with the
     * configured separators: `1 500`.
     */
    public function amountInput(?string $text): string
    {
        return $text === null ? self::NOTHING : $this->ariary->formatInput($text);
    }
}
