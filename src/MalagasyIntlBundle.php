<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntlBundle;

use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\Malagasy;
use Mdgascar\MalagasyIntlBundle\Doctrine\AriaryType;
use Mdgascar\MalagasyIntlBundle\Doctrine\PhoneNumberType;
use Mdgascar\MalagasyIntlBundle\Twig\MalagasyIntlTwigExtension;
use Mdgascar\MalagasyIntlBundle\Validator\AriaryAmountValidator;
use Mdgascar\MalagasyIntlBundle\Validator\MalagasyPhoneValidator;
use Mdgascar\MalagasyIntlBundle\Validator\MalagasyTextValidator;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\Validator\ConstraintValidator;
use Twig\Extension\AbstractExtension;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Registers what the app has the libraries for: the validators with symfony/validator, the
 * Twig filters with twig/twig, and the Doctrine types when DoctrineBundle is enabled.
 */
final class MalagasyIntlBundle extends AbstractBundle
{
    private const string DOCTRINE = 'doctrine';
    private const string ARIARY = 'ariary';
    private const string GROUPING = 'grouping';
    private const string SYMBOL_POSITION = 'symbol_position';
    private const string DECIMAL = 'decimal';
    private const string CURRENCY_DISPLAY = 'currency_display';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode(self::ARIARY)
                    ->info('How the ariary filter, the AriaryAmount constraint and the mg_ariary type write and read amounts.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode(self::GROUPING)
                            ->info('Thousands separator: space (1 500 Ar), dot (1.500 Ar), comma (1,500 Ar, English style; amounts are then read in that style only) or none (1500 Ar, read with no separator at all).')
                            ->enumFqcn(Grouping::class)
                            ->defaultValue(Grouping::DEFAULT)
                        ->end()
                        ->enumNode(self::SYMBOL_POSITION)
                            ->info('after (1 500 Ar, the default) or before (Ar 1 500).')
                            ->enumFqcn(SymbolPosition::class)
                            ->defaultValue(SymbolPosition::DEFAULT)
                        ->end()
                        ->enumNode(self::DECIMAL)
                            ->info('Decimal separator: comma (1 500,50 Ar) or dot. It must differ from the grouping.')
                            ->enumFqcn(DecimalSeparator::class)
                            ->defaultValue(DecimalSeparator::DEFAULT)
                        ->end()
                        ->enumNode(self::CURRENCY_DISPLAY)
                            ->info('symbol (Ar 1 500) or code, the ISO 4217 code (1 500 MGA).')
                            ->enumFqcn(CurrencyDisplay::class)
                            ->defaultValue(CurrencyDisplay::Symbol)
                        ->end()
                    ->end()
                    ->validate()
                        ->ifTrue(self::sameGroupingAndDecimal(...))
                        ->thenInvalid('grouping and decimal cannot be the same character: %s')
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<mixed> $config the processed config: the tree has checked every value
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $services = $configurator->services();
        $ariary = \is_array($config[self::ARIARY]) ? $config[self::ARIARY] : [];
        $services->set(AriaryFormatSettings::class)->args([
            $ariary[self::GROUPING],
            $ariary[self::SYMBOL_POSITION],
            $ariary[self::DECIMAL],
            $ariary[self::CURRENCY_DISPLAY],
        ]);

        $services->set(Malagasy::class)->args(['$ariary' => service(AriaryFormatSettings::class)])->public();

        if (class_exists(ConstraintValidator::class)) {
            $services->set(MalagasyPhoneValidator::class)->tag('validator.constraint_validator');
            $services->set(MalagasyTextValidator::class)->tag('validator.constraint_validator');
            $services->set(AriaryAmountValidator::class)
                ->args([service(AriaryFormatSettings::class)])
                ->tag('validator.constraint_validator');
        }
        if (class_exists(AbstractExtension::class)) {
            $services->set(MalagasyIntlTwigExtension::class)
                ->args([service(AriaryFormatSettings::class)])
                ->tag('twig.extension');
        }
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        if (!$container->hasExtension(self::DOCTRINE)) {
            return;
        }
        $container->prependExtensionConfig(self::DOCTRINE, [
            'dbal' => [
                'types' => [
                    PhoneNumberType::NAME => PhoneNumberType::class,
                    AriaryType::NAME => AriaryType::class,
                ],
            ],
        ]);
    }

    /**
     * @param array{grouping: Grouping, symbol_position: SymbolPosition, decimal: DecimalSeparator, currency_display: CurrencyDisplay} $ariary
     */
    private static function sameGroupingAndDecimal(array $ariary): bool
    {
        return $ariary[self::GROUPING]->value === $ariary[self::DECIMAL]->value;
    }
}
