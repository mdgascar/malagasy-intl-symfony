<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle\Tests;

use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\Malagasy;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class ConfigTest extends KernelTestCase
{
    private const int AMOUNT = 1500;

    public function testWithoutConfigTheCoreDefaultsApply(): void
    {
        $options = $this->service($this->boot(), AriaryFormatSettings::class);

        self::assertSame(Grouping::Space, $options->grouping);
        self::assertSame(SymbolPosition::After, $options->symbolPosition);
        self::assertSame(DecimalSeparator::Comma, $options->decimal);
    }

    public function testTheFacadeUsesTheConfiguredLayout(): void
    {
        $facade = $this->service($this->boot(['ariary' => ['symbol_position' => 'before']]), Malagasy::class);

        self::assertSame("Ar\u{00A0}1\u{00A0}500", $facade->money(self::AMOUNT));
    }

    public function testEachOptionCanBeSet(): void
    {
        $options = $this->service(
            $this->boot(['ariary' => ['grouping' => 'comma', 'symbol_position' => 'after', 'decimal' => 'dot', 'currency_display' => 'code']]),
            AriaryFormatSettings::class,
        );

        self::assertSame(Grouping::Comma, $options->grouping);
        self::assertSame(SymbolPosition::After, $options->symbolPosition);
        self::assertSame(DecimalSeparator::Dot, $options->decimal);
        self::assertSame(CurrencyDisplay::Code, $options->currencyDisplay);
    }

    public function testAnUnknownValueFailsWhenTheContainerIsBuilt(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The value "tab" is not allowed for path "malagasy_intl.ariary.grouping"');

        $this->boot(['ariary' => ['grouping' => 'tab']]);
    }

    public function testTheSameGroupingAndDecimalFailsWhenTheContainerIsBuilt(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('grouping and decimal cannot be the same character');

        $this->boot(['ariary' => ['grouping' => 'dot', 'decimal' => 'dot']]);
    }

    public function testTheOptionsObjectAlsoRejectsTheSameGroupingAndDecimal(): void
    {
        $this->expectException(MalagasyIntlException::class);
        $this->expectExceptionMessage('Grouping and decimal cannot both be "comma".');

        new AriaryFormatSettings(Grouping::Comma, SymbolPosition::Before, DecimalSeparator::Comma);
    }
}
