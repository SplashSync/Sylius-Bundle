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

namespace Splash\SyliusSplashPlugin\Models\Locator;

use Splash\SyliusSplashPlugin\Services\Product;
use Symfony\Contracts\Service\Attribute\SubscribedService;

/**
 * Splash Sylius Locator: Products Services
 */
trait LocatorProductTrait
{
    /**
     * Get Products Create / Load / Update / Delete Manager
     */
    #[SubscribedService(Product\CrudManager::class)]
    public function getProductCrudManager(): Product\CrudManager
    {
        return $this->get(Product\CrudManager::class);
    }

    /**
     * Get Products Translations Manager
     */
    #[SubscribedService(Product\TranslationsManager::class)]
    public function getProductTranslationsManager(): Product\TranslationsManager
    {
        return $this->get(Product\TranslationsManager::class);
    }

    /**
     * Get Products Images Manager
     */
    #[SubscribedService(Product\ImagesManager::class)]
    public function getProductImagesManager(): Product\ImagesManager
    {
        return $this->get(Product\ImagesManager::class);
    }

    /**
     * Get Products Channels Pricing Manager
     */
    #[SubscribedService(Product\PricingManager::class)]
    public function getProductPricingManager(): Product\PricingManager
    {
        return $this->get(Product\PricingManager::class);
    }

    /**
     * Get Products Categories Manager
     */
    #[SubscribedService(Product\TaxonsManager::class)]
    public function getProductTaxonsManager(): Product\TaxonsManager
    {
        return $this->get(Product\TaxonsManager::class);
    }

    /**
     * Get Products Variants Attributes Manager
     */
    #[SubscribedService(Product\AttributesManager::class)]
    public function getProductAttributesManager(): Product\AttributesManager
    {
        return $this->get(Product\AttributesManager::class);
    }

    /**
     * Get Products Attributes Values Manager
     */
    #[SubscribedService(Product\AttributeValuesManager::class)]
    public function getProductAttributeValuesManager(): Product\AttributeValuesManager
    {
        return $this->get(Product\AttributeValuesManager::class);
    }
}
