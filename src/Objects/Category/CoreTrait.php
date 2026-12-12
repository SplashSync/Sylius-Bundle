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

namespace Splash\SyliusSplashPlugin\Objects\Category;

use Splash\Core\Helpers\ObjectsHelper;
use Splash\Templates\CategoryFields;

/**
 * Sylius Taxon Core Fields: Code, Parent, Position & Enabled Flag
 */
trait CoreTrait
{
    /**
     * Build Fields using FieldFactory
     */
    protected function buildCoreFields(): void
    {
        //====================================================================//
        // Code: Generated from Name if Not Given
        $this->fieldsFactory()
            ->createFromTemplate("code", CategoryFields::CODE)
        ;
        //====================================================================//
        // Parent Category: Empty for Root Categories
        // Existing categories as choices: tests never use their own categories
        // as parents, so they can delete them in any order
        $this->fieldsFactory()
            ->createFromTemplate("parent", CategoryFields::PARENT)
            ->addChoices($this->locator->getCategoryCrudManager()->getParentChoices())
        ;
        //====================================================================//
        // Position: Sorted by Parent (Gedmo), Written Positions are Normalized
        $this->fieldsFactory()
            ->createFromTemplate("position", CategoryFields::POSITION)
            ->isNotTested()
        ;
        //====================================================================//
        // Enabled Flag
        $this->fieldsFactory()
            ->createFromTemplate("enabled", CategoryFields::ACTIVE)
            ->isListed()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getCoreFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            case 'code':
            case 'position':
                $this->getGeneric($fieldName);

                break;
            case 'enabled':
                $this->getGenericBool($fieldName);

                break;
            case 'parent':
                $parentId = $this->object->getParent()?->getId();
                $this->out[$fieldName] = $parentId
                    ? ObjectsHelper::encode("Category", (string) $parentId)
                    : null
                ;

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
    protected function setCoreFields(string $fieldName, mixed $fieldData): void
    {
        switch ($fieldName) {
            case 'code':
                if (!empty($fieldData) && is_scalar($fieldData)) {
                    $this->setGeneric($fieldName, (string) $fieldData);
                }

                break;
            case 'position':
                $this->setGeneric($fieldName, is_numeric($fieldData) ? (int) $fieldData : null);

                break;
            case 'enabled':
                $this->setGenericBool($fieldName, $fieldData);

                break;
            case 'parent':
                $this->setParentField($fieldData);

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }

    /**
     * Write Parent Category
     *
     * @param mixed $fieldData Splash Category Object Id, Empty for Root Categories
     */
    private function setParentField(mixed $fieldData): void
    {
        $parentId = (is_string($fieldData) && !empty($fieldData)) ? $fieldData : null;
        if ($this->locator->getCategoryCrudManager()->setParent($this->object, $parentId)) {
            $this->needUpdate();
        }
    }
}
