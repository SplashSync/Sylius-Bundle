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

use Splash\Core\Helpers\ListsHelper;
use Splash\Core\Helpers\ObjectsHelper;
use Splash\Templates\Product\ProductCategoriesFields;

/**
 * Sylius Product Categories Fields: Product Taxons & Main Taxon
 *
 * Categories belong to the product: all its variants share the same list.
 */
trait CategoriesTrait
{
    /**
     * Build Fields using FieldFactory
     */
    private function buildCategoriesFields(): void
    {
        //====================================================================//
        // Category: Link to Category Object (Unique & Unordered Items, from Template)
        $this->fieldsFactory()
            ->createFromTemplate("category", ProductCategoriesFields::CATEGORY_ID)
            ->inList("categories")
        ;
        //====================================================================//
        // Category Code: Read Only
        $this->fieldsFactory()
            ->createFromTemplate("code", ProductCategoriesFields::CATEGORY_CODE)
            ->inList("categories")
            ->isReadOnly()
        ;
        //====================================================================//
        // Category Name: Read Only (from Template), Default Language
        $this->fieldsFactory()
            ->createFromTemplate("name", ProductCategoriesFields::CATEGORY_NAME)
            ->inList("categories")
        ;
        //====================================================================//
        // Default Category: Product Main Taxon
        // Not tested by the validator: Sylius has one main taxon, random flags
        // may set several defaults (covered by unit tests)
        $this->fieldsFactory()
            ->createFromTemplate("default", ProductCategoriesFields::CATEGORY_IS_DEFAULT)
            ->inList("categories")
            ->isNotTested()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    private function getCategoriesFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Check if List field & Init List Array
        $fieldId = ListsHelper::initOutput($this->out, "categories", $fieldName);
        if (!$fieldId) {
            return;
        }
        $manager = $this->locator->getProductTaxonsManager();
        //====================================================================//
        // For All Product Taxons
        foreach ($manager->getTaxons($this->product) as $index => $taxon) {
            $value = match ($fieldId) {
                "category" => ObjectsHelper::encode("Category", (string) $taxon->getId()),
                "code" => $taxon->getCode(),
                "name" => $this->locator->getCategoryTranslationsManager()->getDefaultName($taxon),
                "default" => $manager->isMainTaxon($this->product, $taxon),
                default => null,
            };
            ListsHelper::insert($this->out, "categories", $fieldName, $index, $value);
        }
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     *
     * @param string     $fieldName Field Identifier / Name
     * @param null|array $fieldData Field Data
     */
    private function setCategoriesFields(string $fieldName, ?array $fieldData): void
    {
        if ('categories' != $fieldName) {
            return;
        }
        if ($this->locator->getProductTaxonsManager()->setTaxons($this->product, $fieldData ?? array())) {
            $this->needUpdate("product");
        }
        unset($this->in[$fieldName]);
    }
}
