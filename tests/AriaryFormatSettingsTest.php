<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Tests;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntlBundle\AriaryFormatSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaryFormatSettingsTest extends TestCase
{
    private const int AMOUNT = 1500;
    private const float DECIMAL_AMOUNT = 1500.5;

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function readableAmounts(): iterable
    {
        yield 'an Ariary' => [Ariary::fromInt(self::AMOUNT)];
        yield 'an int' => [self::AMOUNT];
        yield 'a float' => [(float) self::AMOUNT];
        yield 'Malagasy text with spaces' => ['Ar 1 500'];
        yield 'Malagasy text with a dot' => ['1.500 Ar'];
    }

    #[DataProvider('readableAmounts')]
    public function testParseAcceptsAnAmountInEveryFormAnAppHasIt(mixed $value): void
    {
        self::assertEquals(self::AMOUNT, (new AriaryFormatSettings())->parse($value)->amount());
    }

    public function testEnglishStyleOptionsWriteAndReadEnglishStyleText(): void
    {
        $options = new AriaryFormatSettings(Grouping::Comma, SymbolPosition::After, DecimalSeparator::Dot);

        self::assertSame("1,500.5\u{00A0}Ar", $options->format(Ariary::fromFloat(self::DECIMAL_AMOUNT)));
        self::assertSame(self::DECIMAL_AMOUNT, $options->parse('1,500.5')->amount());
        self::assertNull($options->tryParse('1 500'));
    }

    public function testNoGroupingReadsOnlyPlainNumbers(): void
    {
        $options = new AriaryFormatSettings(Grouping::None);

        self::assertSame(self::DECIMAL_AMOUNT, $options->parse('1500,5')->amount());
        self::assertNull($options->tryParse('1 500'));
    }

    public function testParseRejectsOtherTypesWithInvalidType(): void
    {
        try {
            (new AriaryFormatSettings())->parse([self::AMOUNT]);
            self::fail('Expected MalagasyIntlException');
        } catch (MalagasyIntlException $exception) {
            self::assertSame(ErrorCode::InvalidType, $exception->errorCode);
        }
    }

    public function testTryParseReturnsNullForInvalidInput(): void
    {
        $options = new AriaryFormatSettings();

        self::assertNull($options->tryParse(INF));
        self::assertNull($options->tryParse('abc'));
    }
}
