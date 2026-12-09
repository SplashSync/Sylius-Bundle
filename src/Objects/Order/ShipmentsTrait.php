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

use Splash\Core\Client\Splash;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ListsHelper;
use Splash\Core\Helpers\ShipmentContentsHelper;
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
     * Order Shipments Fields Templates
     *
     * @var array<string, class-string>
     */
    private static array $shipmentsTemplates = array(
        "code" => AccountingShipmentsFields::SHIPMENT_SHIPPING_METHOD,
        "name" => AccountingShipmentsFields::SHIPMENT_SHIPPING_METHOD_NAME,
        "state" => AccountingShipmentsFields::SHIPMENT_RAW_STATUS,
        "status" => AccountingShipmentsFields::SHIPMENT_STATUS,
        "tracking" => AccountingShipmentsFields::SHIPMENT_TRACKING_NUMBER,
        "contents" => AccountingShipmentsFields::SHIPMENT_CONTENTS,
    );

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
        foreach (self::$shipmentsTemplates as $fieldId => $template) {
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
            ListsHelper::insert(
                $this->out,
                self::$shipmentsList,
                $fieldName,
                $index,
                $this->getShipmentValue($shipment, $fieldId)
            );
        }
    }

    /**
     * Read Sylius Shipment Field Value
     *
     * @param ShipmentInterface $shipment Sylius Shipment
     * @param string            $fieldId  Shipment Field Identifier
     */
    private function getShipmentValue(ShipmentInterface $shipment, string $fieldId): int|string|null
    {
        $manager = $this->locator->getOrderShipmentsManager();

        return match ($fieldId) {
            'id' => $shipment->getId(),
            'code' => $shipment->getMethod()?->getCode(),
            'name' => $shipment->getMethod()?->getName(),
            'state' => $shipment->getState(),
            'status' => $manager->getStatus($shipment),
            'tracking' => $shipment->getTracking(),
            'contents' => $this->getShipmentContents($shipment),
            default => null,
        };
    }

    /**
     * Read Sylius Shipment Normalized Contents & Log Skipped Lines
     *
     * @param ShipmentInterface $shipment Sylius Shipment
     */
    private function getShipmentContents(ShipmentInterface $shipment): string
    {
        $contents = $this->locator->getOrderShipmentsManager()->getContents($shipment);
        foreach (ShipmentContentsHelper::getErrors() as $error) {
            Splash::log()->war(sprintf("Shipment %s: %s", $shipment->getId(), $error));
        }

        return $contents;
    }
}
