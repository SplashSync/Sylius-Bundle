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

/**
 * Sylius Order Raw States: Order, Payment & Shipping States as Stored by Sylius
 *
 * Information only: no template, no microdata, read only.
 * Values are "[state] Label", with the label translated by Sylius when available.
 */
trait StatusRawTrait
{
    /**
     * Sylius Order Raw States Fields: Field Id => Field Name
     *
     * @var array<string, string>
     */
    private static array $statusRawFields = array(
        "orderState" => "Order State",
        "paymentState" => "Payment State",
        "shippingState" => "Shipping State",
    );

    /**
     * Build Fields using FieldFactory
     */
    public function buildStatusRawFields(): void
    {
        foreach (self::$statusRawFields as $fieldId => $fieldName) {
            $this->fieldsFactory()->create(SplFields::VARCHAR)
                ->identifier($fieldId)
                ->name($fieldName)
                ->description(sprintf("Sylius Raw %s", $fieldName))
                ->group("Meta")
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
    public function getStatusRawFields(string $key, string $fieldName): void
    {
        $state = match ($fieldName) {
            'orderState' => $this->object->getState(),
            'paymentState' => $this->object->getPaymentState(),
            'shippingState' => $this->object->getShippingState(),
            default => false,
        };
        if (false === $state) {
            return;
        }
        $this->out[$fieldName] = $this->locator->getOrderStatesManager()->getReadable($state);
        unset($this->in[$key]);
    }
}
