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

namespace Splash\SyliusSplashPlugin\Objects\Address;

use Splash\Core\Helpers\ObjectsHelper;
use Splash\Templates\AddressFields;

/**
 * Sylius Address Core Fields: Customer & Contact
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
            ->createFromTemplate("customer", AddressFields::PARENT)
            ->isRequired()
        ;
        //====================================================================//
        // Firstname
        $this->fieldsFactory()
            ->createFromTemplate("firstname", AddressFields::FIRSTNAME)
            ->isListed()
            ->isRequired()
        ;
        //====================================================================//
        // Lastname
        $this->fieldsFactory()
            ->createFromTemplate("lastname", AddressFields::LASTNAME)
            ->isListed()
            ->isRequired()
        ;
        //====================================================================//
        // Phone
        $this->fieldsFactory()
            ->createFromTemplate("phoneNumber", AddressFields::PHONE)
            ->isLogged()
            ->isListed()
        ;
        //====================================================================//
        // Company
        $this->fieldsFactory()
            ->createFromTemplate("company", AddressFields::COMPANY)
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
            case 'customer':
                $this->getGenericObject($fieldName, "ThirdParty");

                break;
            case 'firstname':
            case 'lastname':
            case 'company':
            case 'phoneNumber':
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
     */
    public function setCoreFields(string $fieldName, $fieldData): void
    {
        switch ($fieldName) {
            case 'customer':
                if ($fieldData && is_string($fieldData)) {
                    $this->setGenericObject(
                        $fieldName,
                        $this->customers->find((int) ObjectsHelper::id($fieldData))
                    );
                }

                break;
            case 'firstname':
            case 'lastname':
            case 'company':
            case 'phoneNumber':
                $this->setGeneric($fieldName, $fieldData);

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }
}
