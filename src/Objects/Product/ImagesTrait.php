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
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ListsHelper;
use Sylius\Component\Core\Model\ProductImageInterface;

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
        $groupName = "Images";

        //====================================================================//
        // PRODUCT IMAGES
        //====================================================================//

        //====================================================================//
        // Product Images List
        $this->fieldsFactory()->create(SplFields::IMG)
            ->identifier("image")
            ->inList("images")
            ->name("Image")
            ->group($groupName)
            ->microData("http://schema.org/Product", "image")
        ;
        //====================================================================//
        // Product Images => Position
        $this->fieldsFactory()->create(SplFields::INT)
            ->identifier("position")
            ->inList("images")
            ->name("Position")
            ->microData("http://schema.org/Product", "positionImage")
            ->group($groupName)
            ->isReadOnly()
            ->isNotTested()
        ;
        //====================================================================//
        // Product Images => Is Cover
        $this->fieldsFactory()->create(SplFields::BOOL)
            ->identifier("cover")
            ->inList("images")
            ->name("Cover")
            ->microData("http://schema.org/Product", "isCover")
            ->group($groupName)
            ->isNotTested()
        ;
        //====================================================================//
        // Product Images => Is Visible Image
        $this->fieldsFactory()->create(SplFields::BOOL)
            ->identifier("visible")
            ->inList("images")
            ->name("Visible")
            ->microData("http://schema.org/Product", "isVisibleImage")
            ->group($groupName)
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
        foreach ($this->product->getImages() as $index => $image) {
            //====================================================================//
            // Safety Check for PhpStan
            if (!($image instanceof ProductImageInterface)) {
                continue;
            }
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
