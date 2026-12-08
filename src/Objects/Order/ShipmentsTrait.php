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

use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ListsHelper;
use Splash\Templates\Accounting\AccountingShipmentsFields;
use Sylius\Component\Core\Model\ShipmentInterface;

/**
 * Access to Order Shipments List
 */
trait ShipmentsTrait
{
    /**
     * @var string
     */
    private static string $shipmentsList = "shipments";

    /**
     * Build Fields using FieldFactory
     *
     * @return void
     */
    public function buildShipmentsFields(): void
    {
        //====================================================================//
        // Shipment ID (No Template)
        $this->fieldsFactory()->create(SplFields::INT)
            ->identifier("id")
            ->inList(self::$shipmentsList)
            ->name("ID")
            ->description("[Shipments] ID")
            ->group("Shipments")
            ->isReadOnly()
        ;
        //====================================================================//
        // Shipments from Templates
        $templates = array(
            "code" => AccountingShipmentsFields::SHIPMENT_SHIPPING_METHOD,
            "name" => AccountingShipmentsFields::SHIPMENT_SHIPPING_METHOD_NAME,
            "state" => AccountingShipmentsFields::SHIPMENT_STATUS,
            "tracking" => AccountingShipmentsFields::SHIPMENT_TRACKING_NUMBER,
        );
        foreach ($templates as $fieldId => $template) {
            $this->fieldsFactory()
                ->createFromTemplate($fieldId, $template)
                ->inList(self::$shipmentsList)
                ->group("Shipments")
                ->isReadOnly()
            ;
        }
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     *
     * @SuppressWarnings(CyclomaticComplexity)
     */
    protected function getShipmentsFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Check if List field & Init List Array
        $fieldId = ListsHelper::initOutput($this->out, self::$shipmentsList, $fieldName);
        if (!$fieldId) {
            return;
        }
        unset($this->in[$key]);
        //====================================================================//
        // Verify List is Not Empty
        /** @var ShipmentInterface[] $shipments */
        $shipments = $this->object->getShipments();
        if (!$this->object->isShippingRequired() || empty($shipments)) {
            return;
        }
        //====================================================================//
        // Fill List with Data
        foreach ($shipments as $index => $shipment) {
            //====================================================================//
            // READ Fields
            switch ($fieldId) {
                case 'id':
                    $value = $shipment->getId();

                    break;
                case 'code':
                    $method = $shipment->getMethod();
                    $value = $method ? $method->getCode() : null;

                    break;
                case 'name':
                    $method = $shipment->getMethod();
                    $value = $method ? $method->getName() : null;

                    break;
                case 'state':
                    $value = $shipment->getState();

                    break;
                case 'tracking':
                    $value = $shipment->getTracking();

                    break;
                default:
                    return;
            }
            //====================================================================//
            // Insert Data in List
            ListsHelper::insert($this->out, self::$shipmentsList, $fieldName, $index, $value);
        }
    }
}
