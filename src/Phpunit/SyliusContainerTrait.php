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

namespace Splash\SyliusSplashPlugin\Phpunit;

use Splash\SyliusSplashPlugin\Services\System\ChannelsManager;
use Splash\SyliusSplashPlugin\Services\System\PaymentsManager;
use Splash\SyliusSplashPlugin\Services\System\TaxManager;
use Webmozart\Assert\Assert;

/**
 * Access to Splash Sylius Services from Kernel Test Cases
 */
trait SyliusContainerTrait
{
    /**
     * Get Splash Channels Manager
     */
    protected function getChannelsManager(): ChannelsManager
    {
        $manager = static::getContainer()->get(ChannelsManager::class);
        Assert::isInstanceOf($manager, ChannelsManager::class);

        return $manager;
    }

    /**
     * Get Splash Tax Manager
     */
    protected function getTaxManager(): TaxManager
    {
        $manager = static::getContainer()->get(TaxManager::class);
        Assert::isInstanceOf($manager, TaxManager::class);

        return $manager;
    }

    /**
     * Get Splash Payments Manager
     */
    protected function getPaymentsManager(): PaymentsManager
    {
        $manager = static::getContainer()->get(PaymentsManager::class);
        Assert::isInstanceOf($manager, PaymentsManager::class);

        return $manager;
    }

    /**
     * Get a Sylius Service from Test Container
     */
    protected function getSyliusService(string $serviceId): object
    {
        return static::getContainer()->get($serviceId);
    }
}
