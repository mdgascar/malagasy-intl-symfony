<p align="center"><img src="https://raw.githubusercontent.com/mdgascar/.github/main/profile/assets/mark.png" alt="md.gascar" width="72"></p>

# malagasy-intl-symfony

[![CI](https://github.com/mdgascar/malagasy-intl-symfony/actions/workflows/ci.yml/badge.svg)](https://github.com/mdgascar/malagasy-intl-symfony/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/mdgascar/malagasy-intl-symfony)](https://packagist.org/packages/mdgascar/malagasy-intl-symfony)

Symfony validation constraints, Twig filters and Doctrine types for Malagasy phone
numbers, Ariary amounts, number words and dates. Symfony 7.4 LTS and 8, PHP 8.3+
(Symfony 8 needs PHP 8.4).

All the parsing and formatting comes from [mdgascar/malagasy-intl](https://github.com/mdgascar/malagasy-intl-php),
which follows the shared [malagasy-intl spec](https://github.com/mdgascar/malagasy-intl-spec). This
bundle only wires it into Symfony. Docs and playground:
[mdgascar.github.io/malagasy-docs](https://mdgascar.github.io/malagasy-docs/).

```sh
composer require mdgascar/malagasy-intl-symfony
```

With Symfony Flex the bundle is enabled for you. Otherwise add it to `config/bundles.php`:

```php
Mdgascar\MalagasyIntlBundle\MalagasyIntlBundle::class => ['all' => true],
```

Each part needs its library and is skipped without it: the constraints need
`symfony/validator`, the filters `twig/twig`, and the types DoctrineBundle (DBAL 4).

The core `Malagasy` facade is a public service with your `ariary` config: type-hint `Malagasy` in a constructor, or `$container->get(Malagasy::class)`.

## Requirements

PHP 8.3, 8.4 or 8.5 with Symfony 7.4 LTS, or Symfony 8.x on PHP 8.4 and later. Full list:
[Supported versions](https://mdgascar.github.io/malagasy-docs/docs/supported-versions/).

## Validation

```php
use Mdgascar\MalagasyIntlBundle\Validator\AriaryAmount;
use Mdgascar\MalagasyIntlBundle\Validator\MalagasyPhone;
use Symfony\Component\Validator\Constraints as Assert;

final class OrderInput
{
    #[Assert\NotBlank, MalagasyPhone]
    public ?string $phone = null;

    #[Assert\NotBlank, AriaryAmount]
    public ?string $total = null;
}
```

| Constraint                                   | Passes for                                                                                                      | Fails for                                                     |
| -------------------------------------------- | --------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| `MalagasyPhone`                              | `034 12 345 67`, `+261 34 12 345 67`, `020 22 421 19` (fixed line), a `PhoneNumber`                             | `031 12 345 67` (no operator), anything not text              |
| `MalagasyPhone(type: PhoneLineType::Mobile)` | `034 12 345 67`                                                                                                 | `020 22 421 19` (fixed line)                                  |
| `AriaryAmount`                               | `Ar 1 500`, `1.500 Ar`, `1 500,50`, `1500` from JSON, an `Ariary`; negatives only with `sign: AllowedSign::Any` | `- 1`, `1.5` (a dot is not a decimal point by default), `abc` |
| `MalagasyText(ReadableText::Words)`          | `iraika amby roapolo`                                                                                           | `abc`                                                         |
| `MalagasyText(ReadableText::Ordinal)`        | `fahatelo`                                                                                                      | `telo`                                                        |
| `MalagasyText(ReadableText::Date)`           | `2026-11-23`, `23 Novambra 2026`                                                                                | `2026-02-30`                                                  |
| `MalagasyText(ReadableText::Time)`           | `14:30`, `amin'ny roa ora sy telopolo minitra tolakandro`                                                       | `25:00`                                                       |
| `MalagasyText(ReadableText::DateTime)`       | `2026-11-23T14:30`                                                                                              | `2026-11-23`                                                  |

`null` and `''` pass, as with Symfony's own constraints: add `NotBlank` to require a value.
Messages come in English and French (domain `validators`) and can be changed per use with
`message:`, e.g. `#[MalagasyPhone(message: 'Use a Malagasy mobile number.')]`. The violation
codes are `MalagasyPhone::INVALID_ERROR`, `MalagasyPhone::WRONG_TYPE_ERROR` (a number of the
other kind) and `AriaryAmount::INVALID_ERROR`.

## Doctrine types

The bundle registers two column types with DoctrineBundle.

```php
use Doctrine\ORM\Mapping as ORM;
use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;

#[ORM\Entity]
class Order
{
    #[ORM\Column(type: 'mg_phone')] // VARCHAR(16), stored as E.164: +261341234567
    public ?PhoneNumber $phone = null;

    #[ORM\Column(type: 'mg_ariary', precision: 20, scale: 2)] // DECIMAL
    public ?Ariary $total = null;
}

$order->phone = PhoneNumber::parse('034 12 345 67');
$order->total = Ariary::fromInt(1500);
```

The entity holds the value objects, so parse input once (or validate it first, then
parse). A stored value that is not a valid number or amount fails with Doctrine's
`ValueNotConvertible`.

## Twig

```twig
{{ order.total|ariary }}                    {# 1 500 Ar #}
{{ order.phone|mg_phone }}                  {# 034 12 345 67 #}
{{ order.phone|mg_phone('international') }} {# +261 34 12 345 67 #}
{{ 2026|mg_spell }}                         {# enina amby roapolo sy roa arivo #}
{{ 3|mg_ordinal }}                          {# fahatelo #}
{{ '14:30'|mg_time }}                       {# amin'ny roa ora sy telopolo minitra tolakandro #}
{{ order.createdAt|mg_datetime }}           {# 23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro #}
{{ form.phone|mg_phone_input }}           {# 034 12 34: a phone field as typed #}
{{ form.total|mg_amount_input }}          {# 1 500: an amount field as typed #}
{{ 30000000|mg_spell('traditional') }}      {# telo safatsiroa #}
{{ order.createdAt|mg_date }}               {# 27 Novambra 2026 #}
{{ order.createdAt|mg_date('numeric') }}    {# 27/11/2026 #}
```

Each filter takes the typed value (`Ariary`, `PhoneNumber`, any `DateTimeInterface`) or
the raw one (an int, phone text, an ISO date such as `2026-11-27`), and prints nothing for
`null`. The format names are the `PhoneNumberFormat`, `DateStyle` and `NumberSystem` values
(`e164`, `international`, `national`; `short`, `medium`, `long`, `full`, `numeric`;
`standard`, `traditional`); an
unknown name throws `ValueError`. Invalid input throws `MalagasyIntlException`.

## Configuration

Only Ariary amounts have options:

```yaml
# config/packages/malagasy_intl.yaml
malagasy_intl:
  ariary:
    grouping: space # space (1 500 Ar), dot (1.500 Ar), comma (1,500 Ar) or none (1500 Ar)
    symbol_position: after # after (1 500 Ar, the default) or before (Ar 1 500)
    decimal: comma # comma (1 500,50 Ar) or dot
    currency_display: symbol # symbol (1 500 Ar) or code (1 500 MGA)
```

The `ariary` filter writes with these options. `AriaryAmount` reads every Malagasy
separator (space or dot) with the configured decimal separator; with `grouping: comma` it
reads English-style text such as `1,500.50` instead, and with `grouping: none` only plain
numbers such as `1500,50`. An unknown value, or the same
character for grouping and decimal, fails when the container is built.

## Versioning

This bundle has its own version number, following Semantic Versioning, and it says which
`mdgascar/malagasy-intl` versions it works with. Changes are listed in [CHANGELOG.md](CHANGELOG.md).

## Contributing

See [CONTRIBUTING.md](.github/CONTRIBUTING.md) and the organisation
[contributing guide](https://github.com/mdgascar/.github/blob/main/CONTRIBUTING.md).

## License

[MIT](LICENSE)
