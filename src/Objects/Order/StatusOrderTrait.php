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
use Splash\Core\Dictionary\Objects\Order\Status as OrderStatus;
use Splash\SyliusSplashPlugin\Helpers\OrderStatusIdentifier;
use Splash\SyliusSplashPlugin\Helpers\ShippingStatusIdentifier;
use Splash\Templates\Order\OrderStatusFields;

/**
 * Sylius Order Status: Splash Normalized Order Status (Order Object Only)
 *
 * Merges Sylius order, payment & shipping states into a single status.
 * Writable in simple shipping mode only, with prefer write sync mode: the logistic application
 * sends the shipping progress back (shipped, canceled). In multi-shipments mode, the status follows shipments.
 */
trait StatusOrderTrait
{
    /**
     * Order Statuses Supported by Sylius
     *
     * In Transit is accepted on write only, as a shipped order.
     *
     * @var string[]
     */
    private static array $orderStatusChoices = array(
        OrderStatus::CANCELED,
        OrderStatus::DRAFT,
        OrderStatus::PAYMENT_DUE,
        OrderStatus::PROCESSING,
        OrderStatus::IN_TRANSIT,
        OrderStatus::DELIVERED,
    );

    /**
     * Build Order Status Fields using FieldFactory
     */
    protected function buildOrderStatusFields(): void
    {
        $this->fieldsFactory()
            ->createFromTemplate("status", OrderStatusFields::STATUS)
            ->addChoices(array_intersect_key(
                OrderStatus::getAllChoices(),
                array_flip(self::$orderStatusChoices)
            ))
            ->isListed()
            ->isReadOnly(!$this->isSimpleShippingMode())
            // Not tested by the validator: it creates draft orders only, never updated by logistic
            ->isNotTested()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getOrderStatusFields(string $key, string $fieldName): void
    {
        if ("status" != $fieldName) {
            return;
        }
        $this->out[$fieldName] = OrderStatusIdentifier::toSplash($this->object);
        unset($this->in[$key]);
    }

    /**
     * Write requested Field: Simple Shipping Mode Only
     *
     * @param string      $fieldName Field Identifier / Name
     * @param null|string $fieldData Field Data
     */
    protected function setOrderStatusFields(string $fieldName, ?string $fieldData): void
    {
        if ("status" != $fieldName) {
            return;
        }
        unset($this->in[$fieldName]);
        //====================================================================//
        // Empty Status is Never Taken into Account, Same Status is Skipped
        if (!$this->isSimpleShippingMode() || empty($fieldData)) {
            return;
        }
        if ($fieldData == OrderStatusIdentifier::toSplash($this->object)) {
            return;
        }
        //====================================================================//
        // Only Checked Out Orders, not Canceled by Sylius
        if (OrderStatusIdentifier::isDraft($this->object) || OrderStatusIdentifier::isCanceled($this->object)) {
            Splash::log()->war("Order Status: draft or canceled orders are not updated by logistic");

            return;
        }

        //====================================================================//
        // Update Shipping State
        try {
            $updated = $this->locator->getOrderShipmentsManager()->updateShippingStatus(
                $this->object,
                (string) ShippingStatusIdentifier::toSplash($this->object),
                $fieldData
            );
            if ($updated) {
                $this->needUpdate();
            }
        } catch (\Throwable $ex) {
            Splash::log()->err($ex->getMessage());
        }
    }
}
