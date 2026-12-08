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

namespace Splash\SyliusSplashPlugin\Objects\Product;

use Splash\Templates\ProductFields;

/**
 * Sylius Product Core Fields
 */
trait CoreTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildCoreFields(): void
    {
        //====================================================================//
        // Reference
        $this->fieldsFactory()
            ->createFromTemplate("code", ProductFields::SKU)
            ->isPrimary()
            ->isLogged()
        ;
        //====================================================================//
        // Available for Sale
        $this->fieldsFactory()
            ->createFromTemplate("enabled", ProductFields::OFFERED)
            ->isListed()
        ;
        //====================================================================//
        // Parent Product Id
        $this->fieldsFactory()
            ->createFromTemplate("parent_id", ProductFields::PARENT_PRODUCT)
            ->isReadOnly()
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
            case 'code':
                $this->getGeneric($fieldName);

                break;
            case 'enabled':
                $this->getGenericBool($fieldName, "product");

                break;
            case 'parent_id':
                $this->out[$fieldName] = (string) $this->product->getId();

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
     * @param null|scalar $fieldData Field Data
     */
    public function setCoreFields(string $fieldName, $fieldData): void
    {
        switch ($fieldName) {
            //====================================================================//
            // Variant Writing
            case 'code':
                if (!$this->product->getCode()) {
                    $this->product->setCode((string) $fieldData);
                }
                $this->setGeneric($fieldName, $fieldData);

                break;
                //====================================================================//
                // Product Writing
            case 'enabled':
                $this->setGenericBool($fieldName, $fieldData, "product");

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }
}
