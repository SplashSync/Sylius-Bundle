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

use Image;
use Splash\Templates\Product\ProductImagesFields;

/**
 * Access to Product Cover Image Fields
 */
trait CoverImageTrait
{
    /**
     * Build Fields using FieldFactory
     *
     * @return void
     */
    protected function buildCoverImageFields(): void
    {
        $this->fieldsFactory()->createFromTemplate("cover_image", ProductImagesFields::COVER_IMAGE);
        $this->fieldsFactory()->createFromTemplate("cover_image_url", ProductImagesFields::COVER_IMAGE_URL);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     *
     * @return void
     */
    protected function getCoverImageFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // READ Fields
        switch ($fieldName) {
            case 'cover_image':
                $this->out[$fieldName] = $this->getCoverImageDetails();

                break;
            case 'cover_image_url':
                $imgInfo = $this->getCoverImageDetails();
                $this->out[$fieldName] = $imgInfo ? $imgInfo['url'] : null;

                break;
            default:
                return;
        }

        unset($this->in[$key]);
    }

    /**
     * Get Product Cover Image Infos
     *
     * @return null|array
     */
    private function getCoverImageDetails(): ?array
    {
        //====================================================================//
        // For All Available Product Images
        foreach ($this->locator->getProductImagesManager()->getImages($this->product) as $image) {
            return $this->locator->getProductImagesManager()->getImageField($image) ?: null;
        }

        return null;
    }
}
