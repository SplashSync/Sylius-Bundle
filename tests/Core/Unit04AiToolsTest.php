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
use Splash\Core\Dictionary\Objects\Invoice\PaymentMethods as SplashMethods;
use Splash\SyliusSplashPlugin\AiTools\Carriers;
use Splash\SyliusSplashPlugin\AiTools\CheckOrderStatus;
use Splash\SyliusSplashPlugin\AiTools\CheckStock;
use Splash\SyliusSplashPlugin\AiTools\PaymentMethods;
use Splash\SyliusSplashPlugin\Helpers\OrderStatusIdentifier;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\ShippingMethodInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Sylius AI Tools: Standard Capabilities
 */
class Unit04AiToolsTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Payment Methods Resource Lists Enabled Methods with Splash Codes
     */
    public function testPaymentMethodsResource(): void
    {
        $tool = $this->getSyliusService(PaymentMethods::class);
        Assert::assertInstanceOf(PaymentMethods::class, $tool);
        Assert::assertTrue($tool->description()->isResource());
        //====================================================================//
        // Execute Resource
        $response = $tool->execute(array());
        Assert::assertTrue($response->isSuccess(), (string) json_encode($response->toArray()));
        $manager = $this->getPaymentsManager();
        $methods = $manager->getEnabledMethods();
        $items = $response->getData();
        Assert::assertCount(count($methods), $items);
        //====================================================================//
        // Each Item is an Enabled Method, with its Splash Code
        foreach ($methods as $index => $method) {
            $item = $items[$index];
            Assert::assertSame($method->getCode(), $item["code"] ?? null);
            Assert::assertNotEmpty($item["name"] ?? null);
            Assert::assertSame($manager->toSplashMethod($method), $item["method"] ?? null);
        }
    }

    /**
     * Instant Flag is Given for Splash Dictionary Codes Only
     */
    public function testInstantMethods(): void
    {
        $manager = $this->getPaymentsManager();
        Assert::assertTrue($manager->isInstant(SplashMethods::CREDIT_CARD));
        Assert::assertTrue($manager->isInstant(SplashMethods::PAYPAL));
        Assert::assertFalse($manager->isInstant(SplashMethods::BANK));
        Assert::assertFalse($manager->isInstant(SplashMethods::COD));
        Assert::assertNull($manager->isInstant("splash_unmapped_method"));
    }

    /**
     * Carriers Resource Lists Enabled Shipping Methods
     */
    public function testCarriersResource(): void
    {
        $tool = $this->getSyliusService(Carriers::class);
        Assert::assertInstanceOf(Carriers::class, $tool);
        Assert::assertTrue($tool->description()->isResource());
        $response = $tool->execute(array());
        Assert::assertTrue($response->isSuccess(), (string) json_encode($response->toArray()));
        $repository = $this->getSyliusService("sylius.repository.shipping_method");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        $codes = array_map(
            static fn ($method): ?string => ($method instanceof ShippingMethodInterface) ? $method->getCode() : null,
            $repository->findBy(array("enabled" => true), array("position" => "ASC"))
        );
        Assert::assertSame($codes, array_column($response->getData(), "code"));
    }

    /**
     * Stock Check Returns Known SKUs Only
     */
    public function testCheckStock(): void
    {
        $tool = $this->getSyliusService(CheckStock::class);
        Assert::assertInstanceOf(CheckStock::class, $tool);
        $repository = $this->getSyliusService("sylius.repository.product_variant");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        $variant = $repository->findOneBy(array());
        Assert::assertInstanceOf(ProductVariantInterface::class, $variant);
        //====================================================================//
        // One Known & One Unknown SKU
        $response = $tool->execute(array("skus" => array($variant->getCode(), "splash-unknown-sku")));
        Assert::assertTrue($response->isSuccess(), (string) json_encode($response->toArray()));
        $items = $response->getData();
        Assert::assertCount(1, $items);
        Assert::assertSame($variant->getCode(), $items[0]["sku"]);
        Assert::assertSame((int) $variant->getOnHand(), $items[0]["physical"]);
        Assert::assertSame(max(0, $variant->getOnHand() - $variant->getOnHold()), $items[0]["stock"]);
    }

    /**
     * Order Status Check Returns Known Order Numbers Only
     */
    public function testCheckOrderStatus(): void
    {
        $tool = $this->getSyliusService(CheckOrderStatus::class);
        Assert::assertInstanceOf(CheckOrderStatus::class, $tool);
        $repository = $this->getSyliusService("sylius.repository.order");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        $order = $repository->findOneBy(array("checkoutState" => "completed"));
        Assert::assertInstanceOf(OrderInterface::class, $order);
        //====================================================================//
        // One Known & One Unknown Number
        $response = $tool->execute(array("references" => array($order->getNumber(), "splash-unknown-number")));
        Assert::assertTrue($response->isSuccess(), (string) json_encode($response->toArray()));
        $items = $response->getData();
        Assert::assertCount(1, $items);
        Assert::assertSame($order->getNumber(), $items[0]["reference"]);
        Assert::assertSame(OrderStatusIdentifier::toSplash($order), $items[0]["status"]);
        Assert::assertSame(OrderStatusIdentifier::isPaid($order), $items[0]["paid"]);
        $shipments = $items[0]["shipments"] ?? array();
        Assert::assertIsArray($shipments);
        Assert::assertCount(count($order->getShipments()), $shipments);
    }
}
