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

use ArrayObject;
use Splash\Templates\CategoryFields;

/**
 * Sylius Taxon Image Field: First Taxon Image
 */
trait ImageTrait
{
    /**
     * Build Fields using FieldFactory
     */
    protected function buildImageFields(): void
    {
        $this->fieldsFactory()->createFromTemplate("image", CategoryFields::IMAGE);
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getImageFields(string $key, string $fieldName): void
    {
        if ('image' != $fieldName) {
            return;
        }
        $this->out[$fieldName] = $this->locator->getCategoryImageManager()->getImage($this->object);
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     *
     * @param string                 $fieldName Field Identifier / Name
     * @param null|array|ArrayObject $fieldData Field Data
     */
    protected function setImageFields(string $fieldName, array|ArrayObject|null $fieldData): void
    {
        if ('image' != $fieldName) {
            return;
        }
        if ($this->locator->getCategoryImageManager()->setImage($this->object, $fieldData)) {
            $this->needUpdate();
        }
        unset($this->in[$fieldName]);
    }
}
