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

namespace Splash\SyliusSplashPlugin\Objects;

use Splash\Bundle\Attributes\AsStandaloneObject;
use Splash\SyliusSplashPlugin\Helpers\OrderStatusIdentifier;
use Sylius\Component\Core\Model\OrderInterface;

/**
 * Sylius Order Object
 */
#[AsStandaloneObject("Order")]
class Order extends AbstractOrder
{
    use Order\StatusOrderTrait;

    /**
     * Transform Order To Orders List Array Data: Add Order Status
     *
     * @param OrderInterface $order
     *
     * @return array
     */
    protected function getObjectListArray(OrderInterface $order): array
    {
        return array_merge(
            parent::getObjectListArray($order),
            array('status' => OrderStatusIdentifier::toSplash($order))
        );
    }
}
