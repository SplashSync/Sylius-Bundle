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

use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\Assert;
use Splash\Core\Dictionary\Objects\Shipment\Status;
use Splash\Core\Helpers\ShipmentContentsHelper;
use Splash\SyliusSplashPlugin\Dictionary\SyliusShipmentStates;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Splash\SyliusSplashPlugin\Services\Order\ShipmentsManager;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Orders Shipments Manager: Normalized Statuses & Contents
 */
class Unit06ShipmentsTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Sylius Shipments States are Mapped to Splash Normalized Statuses
     */
    public function testShipmentsStatuses(): void
    {
        $manager = $this->getShipmentsManager();
        $shipment = $this->getSyliusService("sylius.factory.shipment");
        Assert::assertTrue(method_exists($shipment, "createNew"));
        $shipment = $shipment->createNew();
        Assert::assertInstanceOf(ShipmentInterface::class, $shipment);
        foreach (SyliusShipmentStates::STATUSES as $state => $status) {
            Assert::assertTrue(Status::isValid($status));
            $shipment->setState($state);
            Assert::assertSame($status, $manager->getStatus($shipment));
        }
        $shipment->setState("splash_unknown_state");
        Assert::assertSame(Status::UNKNOWN, $manager->getStatus($shipment));
    }

    /**
     * Shipments Contents Count Shipped Units by Variant Code
     */
    public function testShipmentsContents(): void
    {
        $manager = $this->getShipmentsManager();
        $orders = $this->getSyliusService("sylius.repository.order");
        Assert::assertInstanceOf(ObjectRepository::class, $orders);
        $checked = 0;
        foreach ($orders->findBy(array(), array("id" => "ASC"), 10) as $order) {
            Assert::assertInstanceOf(OrderInterface::class, $order);
            foreach ($order->getShipments() as $shipment) {
                //====================================================================//
                // Expected: Units Count by Variant Code
                $expected = array();
                foreach ($shipment->getUnits() as $unit) {
                    $variant = $unit->getShippable();
                    Assert::assertInstanceOf(ProductVariantInterface::class, $variant);
                    $sku = (string) $variant->getCode();
                    $expected[$sku] = ($expected[$sku] ?? 0) + 1;
                }
                //====================================================================//
                // Decode Normalized Contents & Compare
                $contents = $manager->getContents($shipment);
                ShipmentContentsHelper::reset();
                Assert::assertTrue(ShipmentContentsHelper::importInline($contents), $contents);
                Assert::assertEqualsCanonicalizing(array_keys($expected), ShipmentContentsHelper::getSkus());
                foreach ($expected as $sku => $qty) {
                    Assert::assertEquals($qty, ShipmentContentsHelper::getQuantity($sku));
                }
                ++$checked;
            }
        }
        Assert::assertGreaterThan(0, $checked, "No Sylius Shipment Found");
    }

    /**
     * Get Splash Orders Shipments Manager
     */
    private function getShipmentsManager(): ShipmentsManager
    {
        $manager = $this->getSyliusService(ShipmentsManager::class);
        Assert::assertInstanceOf(ShipmentsManager::class, $manager);

        return $manager;
    }
}
