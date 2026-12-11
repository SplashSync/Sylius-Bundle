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

use Doctrine\ORM\PersistentCollection;
use Splash\Core\Helpers\ListsHelper;
use Splash\Templates\Product\ProductGalleryFields;

/**
 * Sylius Product Images Fields
 */
trait ImagesTrait
{
    /**
     * Build Fields using FieldFactory
     */
    private function buildImagesFields(): void
    {
        //====================================================================//
        // Image
        $this->fieldsFactory()
            ->createFromTemplate("image", ProductGalleryFields::IMAGE)
            ->inList("images")
        ;
        //====================================================================//
        // Position: Received Images are Sorted by Position
        $this->fieldsFactory()
            ->createFromTemplate("position", ProductGalleryFields::POSITION)
            ->inList("images")
            ->isNotTested()
        ;
        //====================================================================//
        // Is Cover: Read Only, Sylius Cover is the First Image
        $this->fieldsFactory()
            ->createFromTemplate("cover", ProductGalleryFields::IS_COVER)
            ->inList("images")
            ->isReadOnly()
            ->isNotTested()
        ;
        //====================================================================//
        // Is Visible for this Variant
        $this->fieldsFactory()
            ->createFromTemplate("visible", ProductGalleryFields::IS_VISIBLE)
            ->inList("images")
            ->isNotTested()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    private function getImagesFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Check if List field & Init List Array
        $fieldId = ListsHelper::initOutput($this->out, "images", $fieldName);
        if (!$fieldId) {
            return;
        }
        //====================================================================//
        // For All Available Product Images
        $isFirst = true;
        foreach ($this->locator->getProductImagesManager()->getImages($this->product) as $index => $image) {
            //====================================================================//
            // Prepare
            switch ($fieldId) {
                case "image":
                    $value = $this->locator->getProductImagesManager()->getImageField($image);

                    break;
                case "position":
                    $value = $index + 1;

                    break;
                case "visible":
                    $value = $this->locator->getProductImagesManager()->isVisible($this->object, $image);

                    break;
                case "cover":
                    $value = $isFirst;

                    break;
                default:
                    return;
            }
            //====================================================================//
            // Insert Data in List
            ListsHelper::insert($this->out, "images", $fieldName, $index, $value);
            $isFirst = false;
        }
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     */
    private function setImagesFields(string $fieldName, ?array $fieldData): void
    {
        //====================================================================//
        // WRITE Field
        switch ($fieldName) {
            //====================================================================//
            // PRODUCT IMAGES
            //====================================================================//
            case 'images':
                $updated = $this->locator->getProductImagesManager()->setImages($this->object, $fieldData ?? array());
                $images = $this->product->getImages();
                if ($updated || !($images instanceof PersistentCollection) || $images->isDirty()) {
                    $this->needUpdate("product");
                }

                break;
            default:
                return;
        }
        unset($this->in[$fieldName]);
    }
}
