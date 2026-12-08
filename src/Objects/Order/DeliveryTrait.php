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
use Splash\Templates\Accounting\AccountingAddressFields;
use Sylius\Component\Core\Model\AddressInterface;

/**
 * Access to Order Address Fields
 */
trait DeliveryTrait
{
    /**
     * @var null|AddressInterface
     */
    private ?AddressInterface $shippingAddress;

    /**
     * Order Delivery Address Fields Templates (Read Only)
     *
     * Splash Order Shop scope: the order address is the delivery address,
     * same microdata as Gen 2 (PostalAddress / Organization / Person).
     *
     * @var array<string, class-string>
     */
    private static array $deliveryTemplates = array(
        "company" => AccountingAddressFields::ADDRESS_COMPANY,
        "firstname" => AccountingAddressFields::ADDRESS_FIRSTNAME,
        "lastname" => AccountingAddressFields::ADDRESS_LASTNAME,
        "phoneNumber" => AccountingAddressFields::ADDRESS_PHONE,
        "street" => AccountingAddressFields::ADDRESS_STREET,
        "postcode" => AccountingAddressFields::ADDRESS_POSTAL_CODE,
        "city" => AccountingAddressFields::ADDRESS_CITY,
        "provinceName" => AccountingAddressFields::ADDRESS_REGION_NAME,
        "provinceCode" => AccountingAddressFields::ADDRESS_REGION,
        "countrycode" => AccountingAddressFields::ADDRESS_COUNTRY,
        "shipping_note" => AccountingAddressFields::ADDRESS_DESCRIPTION,
    );

    /**
     * Build Fields using FieldFactory
     */
    protected function buildDeliveryAddressFields(): void
    {
        //====================================================================//
        // Delivery Address Fields from Templates
        foreach (self::$deliveryTemplates as $fieldId => $template) {
            $this->fieldsFactory()
                ->createFromTemplate($fieldId, $template)
                ->group("Delivery")
                ->isReadOnly()
            ;
            //====================================================================//
            // Delivery Company is Optional (Template is Required)
            if ("company" === $fieldId) {
                $this->fieldsFactory()->isRequired(false);
            }
        }
        //====================================================================//
        // Contact Full Name (No Template with Gen 2 Microdata)
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("fullName")
            ->name("[D] Contact Name")
            ->microData("http://schema.org/PostalAddress", "alternateName")
            ->group("Delivery")
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     *
     * @return void
     */
    protected function getDeliveryComputedFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Custom Customer Address Fields
        $provinces = $this->locator->getAddressProvincesManager();
        switch ($fieldName) {
            case 'provinceName':
                $this->shippingAddress = $this->object->getShippingAddress();
                $this->out[$fieldName] = $this->shippingAddress
                    ? $provinces->getAddressRegionName($this->shippingAddress)
                    : null
                ;

                break;
            case 'provinceCode':
                $this->shippingAddress = $this->object->getShippingAddress();
                $this->out[$fieldName] = $this->shippingAddress
                    ? $provinces->getAddressRegionCode($this->shippingAddress)
                    : null
                ;

                break;
            case 'fullName':
                $this->shippingAddress = $this->object->getShippingAddress();
                if ($this->shippingAddress) {
                    $this->out[$fieldName] = sprintf(
                        "%s %s",
                        $this->shippingAddress->getFirstName(),
                        $this->shippingAddress->getLastName()
                    );
                } else {
                    $this->out[$fieldName] = null;
                }

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     *
     * @return void
     */
    protected function getDeliveryCustomFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Custom Customer Address Fields
        switch ($fieldName) {
            case 'shipping_note':
                //==============================================================================
                // [CUSTOM] Relay Point Code
                $this->shippingAddress = $this->object->getShippingAddress();
                if ($this->shippingAddress && method_exists($this->shippingAddress, "getPickupPointCode")) {
                    $this->out[$fieldName] = $this->shippingAddress->getPickupPointCode() ?: null;

                    break;
                }

                $this->out[$fieldName] = $this->object->getNotes();

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     *
     * @return void
     */
    protected function getDeliveryGenericFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Generic Customer Address Fields
        switch ($fieldName) {
            case 'company':
            case 'firstname':
            case 'lastname':
            case 'phoneNumber':
            case 'street':
            case 'postcode':
            case 'city':
            case 'countrycode':
                $this->shippingAddress = $this->object->getShippingAddress();
                if ($this->shippingAddress) {
                    $this->getGeneric($fieldName, "shippingAddress");
                } else {
                    $this->out[$fieldName] = null;
                }

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }
}
