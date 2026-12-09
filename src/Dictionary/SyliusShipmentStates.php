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

namespace Splash\SyliusSplashPlugin\Dictionary;

use Splash\Core\Dictionary\Objects\Shipment\Status;
use Sylius\Component\Shipping\Model\ShipmentInterface;

/**
 * Mapping of Sylius Shipments States to Splash Normalized Shipments Statuses
 *
 * Sylius has no preparation step: a "ready" shipment is waiting for its preparation.
 * Sylius does not know deliveries: a "shipped" shipment is in transit.
 */
class SyliusShipmentStates
{
    /**
     * Sylius Shipment State => Splash Shipment Status
     *
     * @var array<string, string>
     */
    public const STATUSES = array(
        ShipmentInterface::STATE_CART => Status::PENDING,
        ShipmentInterface::STATE_READY => Status::PENDING,
        ShipmentInterface::STATE_SHIPPED => Status::IN_TRANSIT,
        ShipmentInterface::STATE_CANCELLED => Status::CANCELED,
    );

    /**
     * Get Splash Shipment Status of a Sylius Shipment State, Unknown States are Empty
     */
    public static function toSplash(?string $state): string
    {
        return self::STATUSES[(string) $state] ?? Status::UNKNOWN;
    }
}
