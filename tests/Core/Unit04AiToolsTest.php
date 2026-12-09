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
use Splash\Core\Dictionary\Objects\Invoice\PaymentMethods as SplashMethods;
use Splash\SyliusSplashPlugin\AiTools\PaymentMethods;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Sylius AI Tools: Payment Methods Resource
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
}
