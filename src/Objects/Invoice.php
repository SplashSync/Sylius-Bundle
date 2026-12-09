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
use Sylius\Component\Core\Model\OrderInterface;

/**
 * Sylius Invoice Object
 *
 * @SuppressWarnings(CamelCasePropertyName)
 */
#[AsStandaloneObject("Invoice")]
class Invoice extends AbstractOrder
{
    use Invoice\StatusInvoiceTrait;

    //====================================================================//
    // Object Definition Parameters
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static string $name = "Invoice";

    /**
     * {@inheritdoc}
     */
    protected static string $description = 'Sylius Invoice Object';

    /**
     * {@inheritdoc}
     */
    protected static string $ico = 'fa fa-money';

    //====================================================================//
    // Object Default Configuration
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static bool $allowPushCreated = false;

    /**
     * {@inheritdoc}
     */
    protected static bool $allowPushUpdated = false;

    /**
     * {@inheritdoc}
     */
    protected static bool $allowPushDeleted = false;

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushCreated = false;

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushUpdated = false;

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushDeleted = false;

    /**
     * Transform Order To Invoices List Array Data: Add Invoice Status
     *
     * @param OrderInterface $order
     *
     * @return array
     */
    protected function getObjectListArray(OrderInterface $order): array
    {
        return array_merge(
            parent::getObjectListArray($order),
            array('status' => self::toInvoiceStatus($order))
        );
    }
}
