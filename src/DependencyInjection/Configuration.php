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

        return $treeBuilder;
    }
}
