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

namespace Splash\SyliusSplashPlugin\Objects\Invoice;

use Splash\Core\Dictionary\Objects\Invoice\Status as InvoiceStatus;
use Splash\SyliusSplashPlugin\Helpers\OrderStatusIdentifier;
use Splash\Templates\Invoice\InvoiceStatusFields;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderPaymentStates;

/**
 * Sylius Invoice Status: Splash Normalized Invoice Payment Status, Read Only
 *
 * Sylius has no invoice: the invoice status is computed from the order.
 * - Draft:         checkout not completed
 * - Canceled:      order or payment cancelled
 * - Complete:      order paid (paid, partially refunded or refunded)
 * - Payment Due:   all other orders (awaiting payment, authorized, partially paid...)
 */
trait StatusInvoiceTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildInvoiceStatusFields(): void
    {
        $this->fieldsFactory()
            ->createFromTemplate("status", InvoiceStatusFields::STATUS)
            ->addChoices(array_intersect_key(InvoiceStatus::getAllChoices(), array_flip(array(
                InvoiceStatus::DRAFT,
                InvoiceStatus::CANCELED,
                InvoiceStatus::PAYMENT_DUE,
                InvoiceStatus::COMPLETE,
            ))))
            ->isListed()
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getInvoiceStatusFields(string $key, string $fieldName): void
    {
        if ("status" != $fieldName) {
            return;
        }
        $this->out[$fieldName] = self::toInvoiceStatus($this->object);
        unset($this->in[$key]);
    }

    /**
     * Compute Splash Invoice Status from Sylius Order
     */
    protected static function toInvoiceStatus(OrderInterface $order): string
    {
        return match (true) {
            OrderStatusIdentifier::isDraft($order) => InvoiceStatus::DRAFT,
            OrderStatusIdentifier::isCanceled($order),
            (OrderPaymentStates::STATE_CANCELLED === $order->getPaymentState()) => InvoiceStatus::CANCELED,
            OrderStatusIdentifier::isPaid($order) => InvoiceStatus::COMPLETE,
            default => InvoiceStatus::PAYMENT_DUE,
        };
    }
}
