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

use Splash\Templates\AddressFields;

/**
 * Sylius Address Postal Fields: Street, City, Postcode, Country & Region
 *
 * Sylius stores either a selected province (code) or a free province name.
 */
trait PostalTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildPostalFields(): void
    {
        //====================================================================//
        // Street
        $this->fieldsFactory()
            ->createFromTemplate("street", AddressFields::STREET)
            ->isRequired()
        ;
        //====================================================================//
        // City Name
        $this->fieldsFactory()
            ->createFromTemplate("city", AddressFields::CITY)
            ->isRequired()
            ->isListed()
        ;
        //====================================================================//
        // Zip Code
        $this->fieldsFactory()
            ->createFromTemplate("postcode", AddressFields::POSTAL_CODE)
            ->isRequired()
        ;
        //====================================================================//
        // Country ISO Code
        $this->fieldsFactory()
            ->createFromTemplate("countrycode", AddressFields::COUNTRY)
            ->isRequired()
        ;
        //====================================================================//
        // State Name: Free Name, or Name of the Selected Province
        $this->fieldsFactory()
            ->createFromTemplate("provinceName", AddressFields::REGION_NAME)
            ->isReadOnly()
        ;
        //====================================================================//
        // State Code: Code of the Selected Province, without Country Prefix
        $this->fieldsFactory()
            ->createFromTemplate("provinceCode", AddressFields::REGION)
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getPostalFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            case 'street':
            case 'city':
            case 'postcode':
            case 'countrycode':
                $this->getGeneric($fieldName);

                break;
            case 'provinceName':
                $this->out[$fieldName] = $this->object->getProvinceName()
                    ?: $this->locator->getAddressProvincesManager()->getName($this->object->getProvinceCode())
                ;

                break;
            case 'provinceCode':
                $this->out[$fieldName] = $this->getProvinceCode();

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
    public function setPostalFields(string $fieldName, $fieldData): void
    {
        switch ($fieldName) {
            case 'street':
            case 'city':
            case 'postcode':
            case 'countrycode':
                $this->setGeneric($fieldName, $fieldData);

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }

    /**
     * Format Address Province Code: Sylius Code without Country Prefix (US-CA => CA)
     */
    private function getProvinceCode(): string
    {
        if (null === $this->object->getCountryCode()) {
            return (string) $this->object->getProvinceCode();
        }

        return substr(
            (string) $this->object->getProvinceCode(),
            strlen($this->object->getCountryCode()) + 1
        );
    }
}
