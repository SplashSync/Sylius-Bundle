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
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ObjectsHelper;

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
            ->create((string) ObjectsHelper::encode("ThirdParty", SplFields::ID))
            ->identifier("customer")
            ->name("Customer")
            ->microData("http://schema.org/Organization", "ID")
            ->isRequired()
            ->isReadOnly(!Splash::isTravisMode())
        ;
        //====================================================================//
        // Customer Email
        $this->fieldsFactory()->create(SplFields::EMAIL)
            ->identifier("email")
            ->name("Customer Email")
            ->microData("http://schema.org/ContactPoint", "email")
            ->isReadOnly()
            ->isIndexed()
        ;
        //====================================================================//
        // Order Number
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("number")
            ->name("Order Reference")
            ->microData("http://schema.org/Order", "orderNumber")
            ->isPrimary()
            ->isRequired()
            ->isListed()
            ->isReadOnly(!Splash::isTravisMode())
        ;
        //====================================================================//
        // Order Date
        $this->fieldsFactory()->create(SplFields::DATE)
            ->identifier("checkoutCompletedAt")
            ->name("Order Date")
            ->microData("http://schema.org/Order", "orderDate")
            ->isReadOnly()
            ->isListed()
        ;
        //====================================================================//
        // Customer Billing Address
        $this->fieldsFactory()
            ->create((string) ObjectsHelper::encode("Address", SplFields::ID))
            ->identifier("billingAddress")
            ->name("Billing Address")
            ->microData("http://schema.org/Order", "billingAddress")
            ->setPreferRead()
            ->isNotTested()
        ;
        //====================================================================//
        // Customer Shipping Address
        $this->fieldsFactory()
            ->create((string) ObjectsHelper::encode("Address", SplFields::ID))
            ->identifier("shippingAddress")
            ->name("Shipping Address")
            ->microData("http://schema.org/Order", "orderDelivery")
            ->setPreferRead()
            ->isNotTested()
        ;
        //====================================================================//
        // Order Note
        $this->fieldsFactory()->create(SplFields::TEXT)
            ->identifier("notes")
            ->name("Order Note")
            ->microData("http://schema.org/Order", "description")
        ;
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
                    $this->setGenericObject($fieldName, $this->getCustomer((string) $fieldData));
                }

                break;
            case 'billingAddress':
            case 'shippingAddress':
                if ($fieldData && is_scalar($fieldData)) {
                    $this->setGenericObject($fieldName, $this->getAddress((string) $fieldData));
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
