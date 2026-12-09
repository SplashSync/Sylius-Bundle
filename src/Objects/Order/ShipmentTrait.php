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

namespace Splash\SyliusSplashPlugin\Objects\Order;

use Splash\Templates\Accounting\AccountingTrackingFields;
use Sylius\Component\Core\Model\ShipmentInterface;

/**
 * Access to Order First Shipments List
 */
trait ShipmentTrait
{
    /**
     * Build Fields using FieldFactory
     *
     * @return void
     */
    public function buildShipmentFields(): void
    {
        //====================================================================//
        // First Shipment - Tracking Number: Writable in Simple Shipping Mode Only
        $this->fieldsFactory()
            ->createFromTemplate("tracking_number", AccountingTrackingFields::TRACKING_NUMBER)
            ->description("[First Shipment] Tracking Number")
            ->isReadOnly(!$this->isSimpleShippingMode())
        ;
        //====================================================================//
        // First Shipment - Carrier Code
        $this->fieldsFactory()
            ->createFromTemplate("carrier_code", AccountingTrackingFields::SHIPPING_METHOD)
            ->description("[First Shipment] Shipping Method Code")
            ->isReadOnly()
        ;
        //====================================================================//
        // First Shipment - Carrier Name
        $this->fieldsFactory()
            ->createFromTemplate("carrier_name", AccountingTrackingFields::SHIPPING_METHOD_NAME)
            ->description("[First Shipment] Shipping Method Name")
            ->isReadOnly()
        ;
    }

    /**
     * Write Given Fields
     *
     * @param string      $fieldName Field Identifier / Name
     * @param null|string $fieldData Field Data
     */
    public function setShipmentFields(string $fieldName, ?string $fieldData): void
    {
        switch ($fieldName) {
            case 'tracking_number':
                //====================================================================//
                // Writable in Simple Shipping Mode Only
                if (!$this->isSimpleShippingMode()) {
                    break;
                }
                $shipment = $this->getFirstShipment();
                //====================================================================//
                // Order without Shipment (Created without Items): Create It
                if ($fieldData && !$shipment) {
                    $shipment = $this->locator->getCarriersManager()->createShipment($this->object);
                }
                if ($fieldData && $shipment && ($fieldData != $shipment->getTracking())) {
                    $shipment->setTracking($fieldData);
                    $this->needUpdate();
                }

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getShipmentFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // READ Fields
        switch ($fieldName) {
            case 'tracking_number':
                $shipment = $this->getFirstShipment();
                $this->out[$fieldName] = $shipment ? $shipment->getTracking() : null;

                break;
            case 'carrier_code':
                $shipment = $this->getFirstShipment();
                $method = $shipment ? $shipment->getMethod() : null;
                $this->out[$fieldName] = $method ? $method->getCode() : null;

                break;
            case 'carrier_name':
                $shipment = $this->getFirstShipment();
                $method = $shipment ? $shipment->getMethod() : null;
                $this->out[$fieldName] = $method ? $method->getName() : null;

                break;
            default:
                return;
        }

        unset($this->in[$key]);
    }

    /**
     * Get Order First Shipment
     *
     * @return null|ShipmentInterface
     */
    protected function getFirstShipment(): ?ShipmentInterface
    {
        return $this->locator->getOrderShipmentsManager()->getFirstShipment($this->object);
    }
}
