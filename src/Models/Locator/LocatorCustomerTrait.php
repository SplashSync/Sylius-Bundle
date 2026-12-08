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

use Splash\SyliusSplashPlugin\Services\Customer;
use Symfony\Contracts\Service\Attribute\SubscribedService;

/**
 * Splash Sylius Locator: Customers Services
 */
trait LocatorCustomerTrait
{
    /**
     * Get Customers Create / Load / Update / Delete Manager
     */
    #[SubscribedService(Customer\CrudManager::class)]
    public function getCustomerCrudManager(): Customer\CrudManager
    {
        return $this->get(Customer\CrudManager::class);
    }

    /**
     * Get Customer Groups Manager
     */
    #[SubscribedService(Customer\GroupsManager::class)]
    public function getCustomerGroupsManager(): Customer\GroupsManager
    {
        return $this->get(Customer\GroupsManager::class);
    }

    /**
     * Get Customer Genders Manager
     */
    #[SubscribedService(Customer\GendersManager::class)]
    public function getCustomerGendersManager(): Customer\GendersManager
    {
        return $this->get(Customer\GendersManager::class);
    }
}
