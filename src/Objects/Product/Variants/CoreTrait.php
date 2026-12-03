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

namespace Splash\SyliusSplashPlugin\Objects\Product\Variants;

use Splash\Core\Client\Splash;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ListsHelper;
use Splash\Core\Helpers\ObjectsHelper;
use Sylius\Component\Core\Model\ProductInterface as Product;
use Sylius\Component\Core\Model\ProductVariantInterface as Variant;

/**
 * Sylius Produitc Variants Core Fields
 */
trait CoreTrait
{
    /**
     * Write Given Fields
     *
     * @param string $fieldName Field Identifier / Name
     * @param mixed  $fieldData Field Data
     */
    public function setVariantsCoreFields(string $fieldName, $fieldData): void
    {
        if (isset($this->in["variants"])) {
            unset($this->in["variants"]);
        }
    }

    /**
     * Build Fields using FieldFactory
     */
    protected function buildVariantsCoreFields(): void
    {
        //====================================================================//
        // Product Variation List - Product Link
        $this->fieldsFactory()->Create((string) ObjectsHelper::encode("Product", SplFields::ID))
            ->identifier("id")
            ->name("Variants")
            ->inList("variants")
            ->microData("http://schema.org/Product", "Variants")
            ->isNotTested()
        ;

        //====================================================================//
        // Product Variation List - Product SKU
        $this->fieldsFactory()->Create(SplFields::VARCHAR)
            ->identifier("code")
            ->name("SKU")
            ->inList("variants")
            ->microData("http://schema.org/Product", "VariationName")
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getVariantsCoreFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Check if List field & Init List Array
        $fieldId = ListsHelper::initOutput($this->out, "variants", $fieldName);
        if (!$fieldId) {
            return;
        }
        //====================================================================//
        // Load Product Variants
        /** @var Variant $variant */
        foreach ($this->product->getVariants() as $index => $variant) {
            //====================================================================//
            // SKIP Current Variant When in PhpUnit/Travis Mode
            if (!$this->isAllowedVariantChild($variant)) {
                continue;
            }

            //====================================================================//
            // Read Products Variants Infos
            switch ($fieldId) {
                case 'id':
                    $value = (string) ObjectsHelper::encode("Product", $variant->getId());

                    break;
                case 'code':
                    $value = $variant->getCode();

                    break;
                default:
                    $value = null;

                    break;
            }
            //====================================================================//
            // Add Variant Infos to List
            ListsHelper::insert($this->out, "variants", $fieldId, $index, $value);
        }
        unset($this->in[$key]);
    }

    //====================================================================//
    // PRIVATE - Tooling Functions
    //====================================================================//

    /**
     * Check if Product Variant Should be Listed
     *
     * @param Variant $variant Combination Resume Array
     *
     * @return bool
     */
    private function isAllowedVariantChild(Variant $variant): bool
    {
        //====================================================================//
        // Not in PhpUnit/Travis Mode => Return All
        if (empty(Splash::input('SPLASH_TRAVIS'))) {
            return true;
        }

        //====================================================================//
        // Travis Mode => Skip Current Product Variant
        return ($variant->getId() != $this->object->getId());
    }
}
