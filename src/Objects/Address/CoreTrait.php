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

use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ObjectsHelper;

/**
 * Sylius Address Core Fields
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
            ->description("Customer Link")
            ->microData("http://schema.org/Organization", "ID")
            ->isRequired()
        ;
        //====================================================================//
        // Firstname
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("firstname")
            ->name("First Name")
            ->microData("http://schema.org/Person", "familyName")
            ->isListed()
            ->isRequired()
        ;
        //====================================================================//
        // Lastname
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("lastname")
            ->name("Last Name")
            ->microData("http://schema.org/Person", "givenName")
            ->isListed()
            ->isRequired()
        ;
        //====================================================================//
        // Phone
        $this->fieldsFactory()->create(SplFields::PHONE)
            ->identifier("phoneNumber")
            ->name("Phone")
            ->isLogged()
            ->microData("http://schema.org/Person", "telephone")
            ->isListed()
        ;

        //====================================================================//
        // Company
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("company")
            ->name("Company Name")
            ->microData("http://schema.org/Organization", "legalName")
        ;
        //====================================================================//
        // Street
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("street")
            ->name("Street")
            ->microData("http://schema.org/PostalAddress", "streetAddress")
            ->isRequired()
        ;
        //====================================================================//
        // City Name
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("city")
            ->name("City")
            ->microData("http://schema.org/PostalAddress", "addressLocality")
            ->isRequired()
            ->isListed()
        ;
        //====================================================================//
        // Zip Code
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("postcode")
            ->name("Zip/Postal Code")
            ->microData("http://schema.org/PostalAddress", "postalCode")
            ->addOption("maxLength", 12)
            ->isRequired()
        ;
        //====================================================================//
        // Country ISO Code
        $this->fieldsFactory()->create(SplFields::COUNTRY)
            ->identifier("countrycode")
            ->name("Country ISO Code")
            ->microData("http://schema.org/PostalAddress", "addressCountry")
            ->isRequired()
        ;
        //====================================================================//
        // State Name
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("provinceName")
            ->name("Province Name")
            ->isReadOnly()
        ;
        //====================================================================//
        // State Code
        $this->fieldsFactory()->create(SplFields::STATE)
            ->identifier("provinceCode")
            ->name("Province Code")
            ->microData("http://schema.org/PostalAddress", "addressRegion")
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     *
     * @SuppressWarnings(CyclomaticComplexity)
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
            case 'city':
            case 'street':
            case 'postcode':
            case 'countrycode':
            case 'provinceName':
                //====================================================================//
                // Direct Readings
                $this->getGeneric($fieldName);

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
     *
     * @SuppressWarnings(CyclomaticComplexity)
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
            case 'city':
            case 'street':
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
     * Format Customer Address Province Code
     *
     * @return string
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
