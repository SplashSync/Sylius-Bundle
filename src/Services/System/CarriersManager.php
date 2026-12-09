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

namespace Splash\SyliusSplashPlugin\Services\System;

use Doctrine\ORM\EntityRepository;
use Sylius\Component\Core\Model\ShippingMethodInterface;

/**
 * Sylius Carriers Manager: Shipping Methods
 */
class CarriersManager
{
    /**
     * Service Constructor
     *
     * @param EntityRepository<object> $shippingMethodRepository
     */
    public function __construct(
        private readonly EntityRepository $shippingMethodRepository,
    ) {
    }

    /**
     * Get Enabled Shipping Methods, by Position
     *
     * @return ShippingMethodInterface[]
     */
    public function getEnabledMethods(): array
    {
        return array_values(array_filter(
            $this->shippingMethodRepository->findBy(array("enabled" => true), array("position" => "ASC")),
            static fn ($method): bool => $method instanceof ShippingMethodInterface
        ));
    }
}
