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

use Splash\SyliusSplashPlugin\Services\Category;
use Symfony\Contracts\Service\Attribute\SubscribedService;

/**
 * Splash Sylius Locator: Categories Services
 */
trait LocatorCategoryTrait
{
    /**
     * Get Categories CRUD Manager
     */
    #[SubscribedService(Category\CrudManager::class)]
    public function getCategoryCrudManager(): Category\CrudManager
    {
        return $this->get(Category\CrudManager::class);
    }

    /**
     * Get Categories Translations Manager
     */
    #[SubscribedService(Category\TranslationsManager::class)]
    public function getCategoryTranslationsManager(): Category\TranslationsManager
    {
        return $this->get(Category\TranslationsManager::class);
    }

    /**
     * Get Categories Image Manager
     */
    #[SubscribedService(Category\ImageManager::class)]
    public function getCategoryImageManager(): Category\ImageManager
    {
        return $this->get(Category\ImageManager::class);
    }
}
