# Changelog

`mdgascar/malagasy-intl-symfony` (formerly `mdgascar/mdg-utils-bundle`) follows Semantic Versioning with its own version number.
Merging `dev` into `main` tags the version in the first heading below and creates the
GitHub release; Packagist picks up the tag.

## 0.9.0

Requires `mdgascar/malagasy-intl` ^0.17 (spec 0.16.0). **Breaking:** times are said with `ora`
(hour) after the hour (`amin'ny roa ora sy telopolo minitra tolakandro` for 14:30). Dates, times
and phone numbers also accept the forms databases and APIs write: one-digit month and day, a
time after a date, seconds, `9h30`, a time zone (read in Madagascar time, UTC+3), a `(0)` after
`+261` and a phone number stored as a number.

**Breaking:** two classes moved into the core, so Laravel and Symfony share one copy.

| Before                                                       | Now                                                 |
| ------------------------------------------------------------ | --------------------------------------------------- |
| `Mdgascar\MalagasyIntlBundle\AriaryFormatSettings`           | `Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings` |
| `Mdgascar\MalagasyIntlBundle\Validator\AllowedSign`          | `Mdgascar\MalagasyIntl\Ariary\AllowedSign`          |
| `InvalidArgumentException` for the same grouping and decimal | `MalagasyIntlException` with `INVALID_TYPE`         |

The core `Malagasy` facade is a public service with your `ariary` config: type-hint `Malagasy` in a constructor, or `$container->get(Malagasy::class)`.

New constraint `MalagasyText(ReadableText::Date)` (also `Words`, `Ordinal`, `Time`, `DateTime`, with `ReadableText` from the core) for text the core reads, in digits or Malagasy words, with English and French messages. New Twig filters `mg_phone_input` and `mg_amount_input` group a field as the user types.

## 0.8.0

Requires `mdgascar/malagasy-intl` ^0.16 (spec 0.15.0). **Breaking:** amounts are written with
the symbol after them by default (`1 500 Ar`); set `symbol_position` to `before` to keep
`Ar 1 500`. Negative amounts are written and accepted (`-1 500 Ar`).

The `AriaryAmount` constraint accepts amounts from 0 up; `new AriaryAmount(sign:
AllowedSign::Any)` also accepts negative amounts (refunds, balances). The Doctrine type reads
negative column values such as `-1500.00`.

## 0.7.0

Requires `mdgascar/malagasy-intl` ^0.15 (spec 0.14.0). New grouping value `none`: amounts are
written with no thousand separator (`Ar 1500`) and read only as plain numbers (`1500,50`).

## 0.6.0

Requires `mdgascar/malagasy-intl` ^0.14 (spec 0.13.0). **Breaking:** times are spelled with
every minute counted (`amin'ny roa sy telopolo minitra tolakandro` for 14:30), and the parts of
the day change at night (`alina` 0–3 and 20–23, `hariva` 18–19).

## 0.5.0

Requires `mdgascar/malagasy-intl` ^0.13 (spec 0.12.0). **Breaking: renamed** so each name says
what it does. Twig filters, constraints and Doctrine types keep their names and behaviour.

| Before                                                   | Now                                                   |
| -------------------------------------------------------- | ----------------------------------------------------- |
| Composer `mdgascar/mdg-utils-bundle`                     | `mdgascar/malagasy-intl-symfony`                      |
| namespace `Mdgascar\MdgUtilsBundle`                      | `Mdgascar\MalagasyIntlBundle`                         |
| `MdgUtilsBundle`                                         | `MalagasyIntlBundle`                                  |
| `MdgUtilsExtension` (Twig)                               | `MalagasyIntlTwigExtension`                           |
| config key `mdg_utils`, `config/packages/mdg_utils.yaml` | `malagasy_intl`, `config/packages/malagasy_intl.yaml` |
| `AriaryOptions` (`read`, `tryRead`)                      | `AriaryFormatSettings` (`parse`, `tryParse`)          |

To upgrade: `composer remove mdgascar/mdg-utils-bundle && composer require
mdgascar/malagasy-intl-symfony`, update `config/bundles.php`, and rename
`config/packages/mdg_utils.yaml` to `malagasy_intl.yaml` with the key `malagasy_intl`.

## 0.4.0

Requires `mdgascar/mdg-utils` ^0.12 (spec 0.11.0).

- The `mg_datetime` Twig filter: `{{ '2026-11-23T14:30'|mg_datetime }}` prints `23 Novambra 2026 amin'ny roa sy sasany tolakandro`.

- The `mg_time` Twig filter: `{{ '14:30'|mg_time }}` prints `amin'ny roa sy sasany tolakandro`.
- Config `mdg_utils.ariary.currency_display`: `symbol` (default, `Ar 1 500`) or `code` (`MGA 1 500`).

## 0.3.0

Requires `mdgascar/mdg-utils` ^0.10 (spec 0.9.0).

- **Breaking:** `MalagasyPhone` now passes for fixed lines (`020 22 421 19`) and `036` numbers,
  as the core does. `#[MalagasyPhone(type: PhoneLineType::Mobile)]` accepts mobile numbers
  only, with its own message and the code `MalagasyPhone::WRONG_TYPE_ERROR`.
- **Breaking:** the `mg_ariary` Doctrine type stores and reads the amount's exact digits, so
  amounts never round. The core's `Ariary->amount` is now `amount()`; `digits` has the exact text.
- The `mg_ordinal` Twig filter: `{{ 3|mg_ordinal }}` prints `fahatelo`.

## 0.2.0

- **Breaking:** the `mg_words` filter is now `mg_spell`, in the domain's words (core 0.9.0). It
  also reads exact decimal text: `{{ '2000000000000000.9'|mg_spell }}`. Requires
  `mdgascar/mdg-utils` ^0.9.

## 0.1.0

First release. Symfony 7.4 LTS and 8, PHP 8.3+, `mdgascar/mdg-utils` ^0.8.

- Validation constraints `MalagasyPhone` and `AriaryAmount`, with messages in English and
  French.
- Doctrine types `mg_phone` (stored as E.164) and `mg_ariary` (stored as DECIMAL), for DBAL 4.
- Twig filters `ariary`, `mg_phone`, `mg_words` and `mg_date`. `mg_words('traditional')` uses one
  name per power of ten (`telo safatsiroa` for 30 000 000).
- Config `mdg_utils.ariary`: grouping, symbol position and decimal separator.
