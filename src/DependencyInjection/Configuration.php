<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace Splash\SyliusSplashPlugin\DependencyInjection;

use Splash\SyliusSplashPlugin\Dictionary\SyliusPaymentMethods;
use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Splash Sylius Bundle Configuration
 */
class Configuration implements ConfigurationInterface
{
    /**
     * @return TreeBuilder
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('splash_sylius_splash');

        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();
        $children = $rootNode->children();
        //====================================================================//
        // Default Channel for New Products
        $children->scalarNode('default_channel')
            ->defaultValue(ConfigurationManager::AUTO_CHANNEL)
            ->cannotBeEmpty()
            ->info('Default Channel Code: new Products & default Prices. "default" = first Sylius channel.')
        ;
        //====================================================================//
        // Weights & Dimensions Units
        $units = $children->arrayNode('units');
        $units->addDefaultsIfNotSet();
        $unitsChildren = $units->children();
        $unitsChildren->scalarNode('weights')->defaultValue("kg");
        $unitsChildren->scalarNode('dimensions')->defaultValue("m");
        //====================================================================//
        // Optional Features
        $features = $children->arrayNode('features');
        $features->addDefaultsIfNotSet();
        $featuresChildren = $features->children();
        $featuresChildren->booleanNode('invoices')
            ->defaultTrue()
            ->info('Invoices: expose Sylius orders as Splash invoices. When disabled, the Invoice object is removed.')
        ;
        $featuresChildren->booleanNode('logistic')
            ->defaultFalse()
            ->info('Logistic mode: orders status & shipments are driven by a logistic application (WMS / OMS).')
        ;
        $featuresChildren->booleanNode('multi_shipments')
            ->defaultFalse()
            ->info('Multi-shipments: orders may be shipped in several parcels, each one with its own contents.')
        ;
        //====================================================================//
        // Payment Methods Mapping: Sylius Code => Splash Payment Method Code
        $children->arrayNode('payment_methods')
            ->info('Sylius payment method code => Splash payment method code. Merged over default mapping.')
            ->useAttributeAsKey('code')
            ->normalizeKeys(false)
            ->scalarPrototype()->cannotBeEmpty()->end()
            ->defaultValue(SyliusPaymentMethods::METHODS)
        ;
        //====================================================================//
        // Payment Gateways Mapping: Sylius Gateway Factory => Splash Payment Method Code
        $children->arrayNode('payment_gateways')
            ->info('Sylius gateway factory name => Splash payment method code. Merged over default mapping.')
            ->useAttributeAsKey('factory')
            ->normalizeKeys(false)
            ->scalarPrototype()->cannotBeEmpty()->end()
            ->defaultValue(SyliusPaymentMethods::GATEWAYS)
        ;

        return $treeBuilder;
    }
}
