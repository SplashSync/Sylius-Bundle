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

namespace Test\Splash\SyliusSplashPlugin\Core;

use PHPUnit\Framework\Assert;
use Splash\Bundle\Connectors\Standalone;
use Splash\Bundle\Dictionary\StandaloneServiceTags;
use Splash\Scopes\Order\Shop;
use Splash\Scopes\Product\GalleryReceiver;
use Splash\Scopes\Product\VariantsReceiver;
use Splash\Scopes\ThirdParty\Provider as ThirdPartyProvider;
use Splash\SyliusSplashPlugin\DependencyInjection\SplashSyliusSplashExtension;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Splash Sylius Connector: Declared Features Scopes
 */
class Unit08ScopesTest extends KernelTestCase
{
    /**
     * Orders Shop Scope is Registered in Simple Logistic Mode Only
     */
    public function testOrderShopScope(): void
    {
        $cases = array(
            array("expected" => true, "features" => array()),
            array("expected" => false, "features" => array("logistic" => false)),
            array("expected" => false, "features" => array("logistic" => true, "multi_shipments" => true)),
        );
        foreach ($cases as $case) {
            $container = new ContainerBuilder();
            $extension = new SplashSyliusSplashExtension();
            $extension->load(array(array("features" => $case["features"])), $container);
            $container->setDefinition(StandaloneServiceTags::ID, new Definition(Standalone::class));
            $extension->process($container);
            $registered = in_array(
                array("registerScope", array(Shop::class)),
                array_map(
                    static fn (array $call): array => array_slice($call, 0, 2),
                    $container->getDefinition(StandaloneServiceTags::ID)->getMethodCalls()
                ),
                true
            );
            Assert::assertSame($case["expected"], $registered, (string) json_encode($case["features"]));
        }
    }

    /**
     * Standalone Connector Declares Static Scopes (CI/CD: Default Simple Shipping, with Orders Shop)
     */
    public function testServiceScopes(): void
    {
        $connector = static::getContainer()->get(StandaloneServiceTags::ID);
        Assert::assertInstanceOf(Standalone::class, $connector);
        $scopes = $connector->getRegisteredScopes();
        foreach (array(ThirdPartyProvider::class, VariantsReceiver::class, GalleryReceiver::class) as $scope) {
            Assert::assertContains($scope::getCode(), $scopes);
        }
        Assert::assertContains(Shop::getCode(), $scopes);
    }
}
