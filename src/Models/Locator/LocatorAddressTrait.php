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

use Splash\SyliusSplashPlugin\Services\Address;
use Symfony\Contracts\Service\Attribute\SubscribedService;

/**
 * Splash Sylius Locator: Addresses Services
 */
trait LocatorAddressTrait
{
    /**
     * Get Addresses CRUD Manager
     */
    #[SubscribedService(Address\CrudManager::class)]
    public function getAddressCrudManager(): Address\CrudManager
    {
        return $this->get(Address\CrudManager::class);
    }

    /**
     * Get Sylius Provinces Manager
     */
    #[SubscribedService(Address\ProvincesManager::class)]
    public function getAddressProvincesManager(): Address\ProvincesManager
    {
        return $this->get(Address\ProvincesManager::class);
    }
}
