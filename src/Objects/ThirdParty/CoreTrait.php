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

namespace Splash\SyliusSplashPlugin\Objects\ThirdParty;

use Splash\Templates\ThirdPartyFields;
use Sylius\Component\Core\Model\CustomerInterface;

/**
 * Sylius Customers Core Fields
 */
trait CoreTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildCoreFields(): void
    {
        //====================================================================//
        // Company
        $this->fieldsFactory()
            ->createFromTemplate("user_id", ThirdPartyFields::NAME)
            ->description("Customer full name, tagged with its id: names are not unique")
            ->isRequired(false)
            ->isReadOnly()
        ;
        //====================================================================//
        // Firstname
        $this->fieldsFactory()
            ->createFromTemplate("firstname", ThirdPartyFields::FIRSTNAME)
            ->isListed()
            ->isLogged()
        ;
        //====================================================================//
        // Lastname
        $this->fieldsFactory()
            ->createFromTemplate("lastname", ThirdPartyFields::LASTNAME)
            ->isListed()
            ->isLogged()
        ;
        //====================================================================//
        // Email
        $this->fieldsFactory()
            ->createFromTemplate("email", ThirdPartyFields::EMAIL)
            ->isRequired()
            ->isPrimary()
            ->isLogged()
            ->isListed()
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
            case 'user_id':
                $this->out[$fieldName] = $this->getLegalName($this->object);

                break;
            case 'firstname':
            case 'lastname':
            case 'email':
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
     * @param string      $fieldName Field Identifier / Name
     * @param null|string $fieldData Field Data
     */
    public function setCoreFields(string $fieldName, ?string $fieldData): void
    {
        switch ($fieldName) {
            case 'firstname':
            case 'lastname':
                $this->setGeneric($fieldName, $fieldData);

                break;
            case 'email':
                $this->setGeneric($fieldName, $fieldData);
                $this->object->setEmailCanonical(strtolower((string) $fieldData));

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }

    /**
     * Build Customer Legal Name: "Firstname Lastname [Id]"
     *
     * Names are not unique, the customer id is always appended.
     * Customer email is used when names are empty.
     */
    protected function getLegalName(CustomerInterface $customer): string
    {
        $fullName = trim(sprintf("%s %s", $customer->getFirstName(), $customer->getLastName()));

        return sprintf("%s [%s]", $fullName ?: (string) $customer->getEmail(), $customer->getId());
    }
}
