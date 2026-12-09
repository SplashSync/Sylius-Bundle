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
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Splash\SyliusSplashPlugin\Services\Order\StatesManager;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Component\Core\OrderShippingStates;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Orders States Manager: Readable Sylius Raw States
 */
class Unit07StatesTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Sylius States are Prefixed with Raw Code & Translated by Sylius
     */
    public function testTranslatedStates(): void
    {
        $manager = $this->getStatesManager();
        $states = array(
            OrderInterface::STATE_NEW,
            OrderInterface::STATE_FULFILLED,
            OrderPaymentStates::STATE_AWAITING_PAYMENT,
            OrderPaymentStates::STATE_PAID,
            OrderShippingStates::STATE_READY,
            OrderShippingStates::STATE_SHIPPED,
        );
        foreach ($states as $state) {
            $readable = (string) $manager->getReadable($state);
            Assert::assertStringStartsWith(sprintf("[%s] ", $state), $readable);
            Assert::assertStringNotContainsString(StatesManager::TRANS_PREFIX, $readable);
        }
    }

    /**
     * Unknown States stay Raw, Empty States are Null
     */
    public function testRawStates(): void
    {
        $manager = $this->getStatesManager();
        Assert::assertSame("[splash_unknown_state]", $manager->getReadable("splash_unknown_state"));
        Assert::assertNull($manager->getReadable(null));
        Assert::assertNull($manager->getReadable(""));
    }

    /**
     * Get Splash Orders States Manager
     */
    private function getStatesManager(): StatesManager
    {
        $manager = $this->getSyliusService(StatesManager::class);
        Assert::assertInstanceOf(StatesManager::class, $manager);

        return $manager;
    }
}
