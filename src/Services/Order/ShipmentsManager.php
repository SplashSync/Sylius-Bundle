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

namespace Splash\SyliusSplashPlugin\Services\Order;

use DateTime;
use Exception;
use Splash\Core\Dictionary\Objects\Order\Status as OrderStatus;
use Splash\Core\Dictionary\Objects\Shipment\Status;
use Splash\Core\Helpers\ShipmentContentsHelper;
use Splash\SyliusSplashPlugin\Dictionary\SyliusShipmentStates;
use Splash\SyliusSplashPlugin\Helpers\ShippingStatusIdentifier;
use Sylius\Abstraction\StateMachine\StateMachineInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\OrderShippingStates;
use Sylius\Component\Core\OrderShippingTransitions;

/**
 * Orders Shipments Manager
 * Access to Orders Shipments & Shipping State Transitions
 */
class ShipmentsManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly StateMachineInterface $stateMachine,
    ) {
    }

    /**
     * Get Order First Shipment
     */
    public function getFirstShipment(OrderInterface $order): ?ShipmentInterface
    {
        $shipment = $order->getShipments()->first();

        return ($shipment instanceof ShipmentInterface) ? $shipment : null;
    }

    /**
     * Get Shipment Splash Normalized Status
     */
    public function getStatus(ShipmentInterface $shipment): string
    {
        return SyliusShipmentStates::STATUSES[(string) $shipment->getState()] ?? Status::UNKNOWN;
    }

    /**
     * Get Shipment Normalized Contents (Splash Inline: "SKU | Qty: 2")
     *
     * One Sylius shipment unit is one shipped piece: units are counted by variant code (SKU).
     * Units without variant code are skipped & reported by ShipmentContentsHelper::getErrors().
     */
    public function getContents(ShipmentInterface $shipment): string
    {
        ShipmentContentsHelper::reset();
        foreach ($shipment->getUnits() as $unit) {
            $variant = $unit->getShippable();
            ShipmentContentsHelper::add(
                ($variant instanceof ProductVariantInterface) ? (string) $variant->getCode() : ""
            );
        }

        return ShipmentContentsHelper::toInline();
    }

    /**
     * Update Order Shipping Status
     *
     * @param OrderInterface $order   Sylius Order
     * @param string         $current Current Splash Shipping Status
     * @param string         $new     New Splash Shipping Status
     *
     * @throws Exception
     *
     * @return bool TRUE if Order was Updated
     *
     * @SuppressWarnings(CyclomaticComplexity)
     */
    public function updateShippingStatus(OrderInterface $order, string $current, string $new): bool
    {
        $updated = false;
        //====================================================================//
        // Cancelled => Ready [FORCED]
        if (OrderStatus::isCanceled($current) && !OrderStatus::isCanceled($new)) {
            //====================================================================//
            // Force Order State to Ready
            $order->setShippingState(OrderShippingStates::STATE_READY);
            //====================================================================//
            // Force Set First Shipment State to Ready
            $this->getFirstShipment($order)?->setState(ShipmentInterface::STATE_READY);
            $current = (string) ShippingStatusIdentifier::toSplash($order);
            $updated = true;
        }
        //====================================================================//
        // Ready => Cancelled
        if (OrderStatus::isCanceled($new)) {
            //====================================================================//
            // Move Order State to Cancelled by State Machine
            $this->stateMachine->apply(
                $order,
                OrderShippingTransitions::GRAPH,
                OrderShippingTransitions::TRANSITION_CANCEL
            );
            //====================================================================//
            // Force Set First Shipment State to Cancelled
            $this->getFirstShipment($order)?->setState(ShipmentInterface::STATE_CANCELLED);

            return true;
        }
        //====================================================================//
        // Ready => Shipped
        if (OrderStatus::isShipped($new) || OrderStatus::isDelivered($new)) {
            //====================================================================//
            // Only if Order not Already Shipped (OrderInTransit is OrderDelivered there...)
            if (!OrderStatus::isDelivered($current)) {
                $this->stateMachine->apply(
                    $order,
                    OrderShippingTransitions::GRAPH,
                    OrderShippingTransitions::TRANSITION_SHIP
                );
            }
            //====================================================================//
            // Force Set First Shipment State to Shipped
            // Only if Shipment not Already Shipped (OrderInTransit is OrderDelivered there...)
            $shipment = $this->getFirstShipment($order);
            if ($shipment && (ShipmentInterface::STATE_SHIPPED != $shipment->getState())) {
                $shipment->setState(ShipmentInterface::STATE_SHIPPED);
                $shipment->setShippedAt(new DateTime());
            }

            return true;
        }

        return $updated;
    }
}
