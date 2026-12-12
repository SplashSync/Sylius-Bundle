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

namespace Splash\SyliusSplashPlugin\Services;

use Splash\SyliusSplashPlugin\Models\Locator as LocatorTraits;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Webmozart\Assert\Assert;

/**
 * Splash Sylius Services Locator
 *
 * Single access point to the bundle services used by Splash objects.
 * Services are subscribed per getter (#[SubscribedService] in the Locator
 * traits, one trait per Services sub-folder): only the services a request
 * uses are built.
 */
class SyliusSplashLocator implements ServiceSubscriberInterface
{
    use ServiceMethodsSubscriberTrait;
    use LocatorTraits\LocatorSystemTrait;
    use LocatorTraits\LocatorProductTrait;
    use LocatorTraits\LocatorCategoryTrait;
    use LocatorTraits\LocatorCustomerTrait;
    use LocatorTraits\LocatorAddressTrait;
    use LocatorTraits\LocatorOrderTrait;

    /**
     * Fetch a subscribed service & check its type
     *
     * @template T of object
     *
     * @param class-string<T> $serviceClass
     *
     * @return T
     */
    protected function get(string $serviceClass): object
    {
        Assert::isInstanceOf(
            $service = $this->container->get($serviceClass),
            $serviceClass
        );

        return $service;
    }
}
