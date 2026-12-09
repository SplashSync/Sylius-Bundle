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

use Splash\SyliusSplashPlugin\Services\Order;
use Symfony\Contracts\Service\Attribute\SubscribedService;

/**
 * Splash Sylius Locator: Orders Services
 */
trait LocatorOrderTrait
{
    /**
     * Get Orders CRUD Manager
     */
    #[SubscribedService(Order\CrudManager::class)]
    public function getOrderCrudManager(): Order\CrudManager
    {
        return $this->get(Order\CrudManager::class);
    }

    /**
     * Get Orders Shipments Manager
     */
    #[SubscribedService(Order\ShipmentsManager::class)]
    public function getOrderShipmentsManager(): Order\ShipmentsManager
    {
        return $this->get(Order\ShipmentsManager::class);
    }

    /**
     * Get Orders Raw States Manager
     */
    #[SubscribedService(Order\StatesManager::class)]
    public function getOrderStatesManager(): Order\StatesManager
    {
        return $this->get(Order\StatesManager::class);
    }
}
