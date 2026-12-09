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
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\Model\ShippingMethodInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Sylius Carriers Manager: Shipping Methods
 */
class CarriersManager
{
    /**
     * Service Constructor
     *
     * @param EntityRepository<object>            $shippingMethodRepository
     * @param FactoryInterface<ShipmentInterface> $shipmentFactory
     */
    public function __construct(
        private readonly EntityRepository $shippingMethodRepository,
        private readonly FactoryInterface $shipmentFactory,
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

    /**
     * Get Default Shipping Method of an Order: First Enabled Method of its Channel
     */
    public function getDefaultMethod(OrderInterface $order): ?ShippingMethodInterface
    {
        $channel = $order->getChannel();
        foreach ($this->getEnabledMethods() as $method) {
            if (!$channel || $method->hasChannel($channel)) {
                return $method;
            }
        }

        return null;
    }

    /**
     * Create a Shipment for an Order without Shipment, with its Default Shipping Method
     *
     * Shop orders always have a shipment: only orders created without items have none.
     */
    public function createShipment(OrderInterface $order): ?ShipmentInterface
    {
        $method = $this->getDefaultMethod($order);
        if (!$method) {
            return null;
        }
        $shipment = $this->shipmentFactory->createNew();
        $shipment->setMethod($method);
        $order->addShipment($shipment);

        return $shipment;
    }
}
