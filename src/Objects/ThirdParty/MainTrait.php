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

use Splash\Core\Dictionary\SplFields;
use Splash\Templates\ThirdPartyFields;

/**
 * Sylius Customers Main Fields
 */
trait MainTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildMainFields(): void
    {
        //====================================================================//
        // Phone
        $this->fieldsFactory()
            ->createFromTemplate("phoneNumber", ThirdPartyFields::MOBILE)
            ->isIndexed()
            ->isListed()
            ->isLogged()
        ;
        //====================================================================//
        // Birth Date
        $this->fieldsFactory()->create(SplFields::DATE)
            ->identifier("birthday")
            ->name("Birthday")
            ->microData("http://schema.org/Person", "birthDate")
        ;
        //====================================================================//
        // Newsletter
        $this->fieldsFactory()
            ->createFromTemplate("SubscribedToNewsletter", ThirdPartyFields::NEWSLETTER)
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getMainFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            //====================================================================//
            // Direct Readings
            case 'phoneNumber':
                $this->getGeneric($fieldName);

                break;
            case 'birthday':
                $this->getGenericDate($fieldName);

                break;
            case 'SubscribedToNewsletter':
                $this->getGenericBool($fieldName);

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
    public function setMainFields(string $fieldName, $fieldData): void
    {
        switch ($fieldName) {
            case 'phoneNumber':
                $this->setGeneric($fieldName, $fieldData);

                break;
            case 'birthday':
                $this->setGenericDate($fieldName, $fieldData);

                break;
            case 'SubscribedToNewsletter':
                $this->setGenericBool($fieldName, $fieldData);

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }
}
