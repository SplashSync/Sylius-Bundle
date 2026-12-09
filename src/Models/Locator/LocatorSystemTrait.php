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

namespace Splash\SyliusSplashPlugin\Models\Locator;

use Splash\SyliusSplashPlugin\Services\System\CarriersManager;
use Splash\SyliusSplashPlugin\Services\System\ChannelsManager;
use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Splash\SyliusSplashPlugin\Services\System\PaymentsManager;
use Splash\SyliusSplashPlugin\Services\System\TaxManager;
use Splash\SyliusSplashPlugin\Services\System\UnitsManager;
use Symfony\Contracts\Service\Attribute\SubscribedService;

/**
 * Splash Sylius Locator: System Services
 */
trait LocatorSystemTrait
{
    /**
     * Get Splash Sylius Bundle Configuration
     */
    #[SubscribedService(ConfigurationManager::class)]
    public function getConfiguration(): ConfigurationManager
    {
        return $this->get(ConfigurationManager::class);
    }

    /**
     * Get Sylius Channels Manager
     */
    #[SubscribedService(ChannelsManager::class)]
    public function getChannelsManager(): ChannelsManager
    {
        return $this->get(ChannelsManager::class);
    }

    /**
     * Get Sylius Tax Rates Manager
     */
    #[SubscribedService(TaxManager::class)]
    public function getTaxManager(): TaxManager
    {
        return $this->get(TaxManager::class);
    }

    /**
     * Get Sylius Payments Manager
     */
    #[SubscribedService(PaymentsManager::class)]
    public function getPaymentsManager(): PaymentsManager
    {
        return $this->get(PaymentsManager::class);
    }

    /**
     * Get Weights & Dimensions Units Manager
     */
    #[SubscribedService(UnitsManager::class)]
    public function getUnitsManager(): UnitsManager
    {
        return $this->get(UnitsManager::class);
    }

    /**
     * Get Carriers Manager (Shipping Methods)
     */
    #[SubscribedService(CarriersManager::class)]
    public function getCarriersManager(): CarriersManager
    {
        return $this->get(CarriersManager::class);
    }
}
