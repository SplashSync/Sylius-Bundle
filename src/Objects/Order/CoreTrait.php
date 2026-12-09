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

use Exception;
use Splash\Core\Client\Splash;
use Splash\Core\Helpers\ObjectsHelper;
use Splash\Templates\Accounting\AccountingAddressFields;
use Splash\Templates\Accounting\AccountingCoreFields;
use Splash\Templates\Common\CommonNotesFields;
use Splash\Templates\Order\OrderCoreFields;

/**
 * Sylius Order Core Fields
 */
trait CoreTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildCoreFields(): void
    {
        //====================================================================//
        // Customer
        $this->fieldsFactory()
            ->createFromTemplate("customer", AccountingCoreFields::THIRD_PARTY)
            ->isRequired()
            ->isReadOnly(!Splash::isCiCdMode())
        ;
        //====================================================================//
        // Customer Email
        $this->fieldsFactory()
            ->createFromTemplate("email", AccountingAddressFields::ADDRESS_EMAIL)
            ->name("Customer Email")
            ->isReadOnly()
        ;
        //====================================================================//
        // Order Reference (Customer Reference)
        $this->fieldsFactory()
            ->createFromTemplate("number", OrderCoreFields::REF_CUSTOMER)
            ->isPrimary()
            ->isReadOnly(!Splash::isCiCdMode())
        ;
        //====================================================================//
        // Order Date: Not Required, Empty until Checkout is Completed
        $this->fieldsFactory()
            ->createFromTemplate("checkoutCompletedAt", OrderCoreFields::DATE)
            ->isRequired(false)
            ->isReadOnly()
        ;
        //====================================================================//
        // Billing Address
        $this->fieldsFactory()
            ->createFromTemplate("billingAddress", AccountingCoreFields::BILLING_ADDRESS)
            ->setPreferRead()
            ->isNotTested()
        ;
        //====================================================================//
        // Shipping Address
        $this->fieldsFactory()
            ->createFromTemplate("shippingAddress", AccountingCoreFields::SHIPPING_ADDRESS)
            ->setPreferRead()
            ->isNotTested()
        ;
        //====================================================================//
        // Order Note: Customer Public Note
        $this->fieldsFactory()->createFromTemplate("notes", CommonNotesFields::PUBLIC_NOTE);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getCoreFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            //====================================================================//
            // Static Id Readings
            case 'customer':
                $this->getGenericObject($fieldName, "ThirdParty");

                break;
            case 'email':
                $customer = $this->object->getCustomer();
                $this->out[$fieldName] = $customer ? $customer->getEmail() : "";

                break;
            case 'billingAddress':
            case 'shippingAddress':
                $this->getGenericObject($fieldName, "Address");

                break;
            case 'checkoutCompletedAt':
                $this->getGenericDate($fieldName);

                break;
            case 'number':
            case 'notes':
                $this->getGeneric($fieldName);

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     *
     * @param string $fieldName Field Identifier / Name
     * @param mixed  $fieldData Field Data
     *
     * @throws Exception
     *
     * @SuppressWarnings(CyclomaticComplexity)
     */
    public function setCoreFields(string $fieldName, $fieldData): void
    {
        switch ($fieldName) {
            case 'customer':
                if ($fieldData && is_scalar($fieldData)) {
                    $this->setGenericObject(
                        $fieldName,
                        $this->locator->getCustomerCrudManager()->load((string) ObjectsHelper::id((string) $fieldData))
                    );
                }

                break;
            case 'billingAddress':
            case 'shippingAddress':
                if ($fieldData && is_scalar($fieldData)) {
                    $this->setGenericObject(
                        $fieldName,
                        $this->locator->getAddressCrudManager()->load((string) ObjectsHelper::id((string) $fieldData))
                    );
                }

                break;
            case 'number':
            case 'notes':
                $this->setGeneric($fieldName, $fieldData);

                break;
            case 'checkoutCompletedAt':
                $this->setGenericDate($fieldName, $fieldData);

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }
}
