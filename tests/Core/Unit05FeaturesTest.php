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
use Splash\SyliusSplashPlugin\DependencyInjection\Configuration;
use Splash\SyliusSplashPlugin\DependencyInjection\SplashSyliusSplashExtension;
use Splash\SyliusSplashPlugin\Objects\Invoice;
use Splash\SyliusSplashPlugin\Objects\Order;
use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Splash Sylius Bundle Configuration: Optional Features
 */
class Unit05FeaturesTest extends KernelTestCase
{
    /**
     * Default Features: Invoices & Simple Shipping (Logistic without Multi-Shipments)
     */
    public function testDefaultFeatures(): void
    {
        $manager = $this->buildManager(array());
        Assert::assertTrue($manager->isInvoicesEnabled());
        Assert::assertTrue($manager->isLogisticMode());
        Assert::assertFalse($manager->isMultiShipmentsMode());
        Assert::assertTrue($manager->isSimpleShippingMode());
    }

    /**
     * Features are Enabled from Bundle Configuration
     */
    public function testEnabledFeatures(): void
    {
        $manager = $this->buildManager(array(
            "features" => array("logistic" => true, "multi_shipments" => true),
        ));
        Assert::assertTrue($manager->isLogisticMode());
        Assert::assertTrue($manager->isMultiShipmentsMode());
        Assert::assertFalse($manager->isSimpleShippingMode());
        //====================================================================//
        // Simple Shipping: Logistic without Multi-Shipments
        $manager = $this->buildManager(array("features" => array("logistic" => true)));
        Assert::assertTrue($manager->isLogisticMode());
        Assert::assertFalse($manager->isMultiShipmentsMode());
        Assert::assertTrue($manager->isSimpleShippingMode());
        //====================================================================//
        // Features are Independent
        $manager = $this->buildManager(array("features" => array("logistic" => false, "multi_shipments" => true)));
        Assert::assertFalse($manager->isLogisticMode());
        Assert::assertTrue($manager->isMultiShipmentsMode());
        Assert::assertFalse($manager->isSimpleShippingMode());
    }

    /**
     * Invoices Feature Disabled: Invoice Object Service is Removed
     */
    public function testDisabledInvoices(): void
    {
        $manager = $this->buildManager(array("features" => array("invoices" => false)));
        Assert::assertFalse($manager->isInvoicesEnabled());
        //====================================================================//
        // Load Bundle Extension in an Empty Container
        foreach (array(true, false) as $enabled) {
            $container = new ContainerBuilder();
            (new SplashSyliusSplashExtension())->load(
                array(array("features" => array("invoices" => $enabled))),
                $container
            );
            Assert::assertSame($enabled, $container->hasDefinition(Invoice::class));
            Assert::assertTrue($container->hasDefinition(Order::class));
        }
    }

    /**
     * Configuration Manager Service Exposes Features (CI/CD: Defaults)
     */
    public function testServiceFeatures(): void
    {
        $manager = static::getContainer()->get(ConfigurationManager::class);
        Assert::assertInstanceOf(ConfigurationManager::class, $manager);
        Assert::assertTrue($manager->isInvoicesEnabled());
        Assert::assertTrue($manager->isLogisticMode());
        Assert::assertFalse($manager->isMultiShipmentsMode());
    }

    /**
     * Build a Configuration Manager from a Raw Bundle Configuration
     *
     * @param array<string, mixed> $config Raw Bundle Configuration
     */
    private function buildManager(array $config): ConfigurationManager
    {
        $processed = (new Processor())->processConfiguration(new Configuration(), array($config));

        return new ConfigurationManager($processed, "en_US", "/tmp");
    }
}
