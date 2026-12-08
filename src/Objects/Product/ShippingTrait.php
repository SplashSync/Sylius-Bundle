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
 * Sylius Product Shipping Fields
 */
trait ShippingTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildShippingFields(): void
    {
        //====================================================================//
        // Weight & Dimensions (Sylius Units, Converted by Units Manager)
        $this->fieldsFactory()->createFromTemplate("weight", ProductFields::WEIGHT);
        $this->fieldsFactory()->createFromTemplate("height", ProductFields::HEIGHT);
        $this->fieldsFactory()->createFromTemplate("depth", ProductFields::LENGTH);
        $this->fieldsFactory()->createFromTemplate("width", ProductFields::WIDTH);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getShippingFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            //====================================================================//
            // Variant Readings
            case 'weight':
                $this->out[$fieldName] = $this->locator->getUnitsManager()->normalizeWeight($this->object->getWeight());

                break;
            case 'height':
                $this->out[$fieldName] = $this->locator->getUnitsManager()->normalizeLength($this->object->getHeight());

                break;
            case 'depth':
                $this->out[$fieldName] = $this->locator->getUnitsManager()->normalizeLength($this->object->getDepth());

                break;
            case 'width':
                $this->out[$fieldName] = $this->locator->getUnitsManager()->normalizeLength($this->object->getWidth());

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
    public function setShippingFields(string $fieldName, $fieldData): void
    {
        switch ($fieldName) {
            //====================================================================//
            // Variant Readings
            case 'weight':
                if (is_null($fieldData) || is_numeric($fieldData)) {
                    $this->setGeneric($fieldName, $this->locator->getUnitsManager()->convertWeight((float) $fieldData));
                }

                break;
            case 'height':
            case 'depth':
            case 'width':
                if (is_null($fieldData) || is_numeric($fieldData)) {
                    $this->setGeneric($fieldName, $this->locator->getUnitsManager()->convertLength((float) $fieldData));
                }

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }
}
