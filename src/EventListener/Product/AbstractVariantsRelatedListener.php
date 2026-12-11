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

namespace Splash\SyliusSplashPlugin\EventListener\Product;

use Splash\Bundle\Models\AbstractConnector;
use Splash\SyliusSplashPlugin\EventListener\AbstractSyliusListener;
use Sylius\Component\Product\Model\ProductVariantInterface;

/**
 * Base Listener for Entities Related to Product Variants
 *
 * These entities are not Splash objects: their updates are committed
 * on the related Product Variants (Splash Product Object).
 * Register them on postUpdate only.
 */
abstract class AbstractVariantsRelatedListener extends AbstractSyliusListener
{
    /**
     * Get Product Variants Related to a Changed Entity
     *
     * @return iterable<ProductVariantInterface>
     */
    abstract protected static function getRelatedVariants(object $object): iterable;

    /**
     * Related Entities have no Splash ID: no Direct Commit
     *
     * @inheritDoc
     *
     * @SuppressWarnings(UnusedFormalParameter)
     */
    protected function getObjectIdentifier(object $object, AbstractConnector $connector): ?string
    {
        return null;
    }

    /**
     * Commit Related Product Variants
     *
     * @inheritDoc
     *
     * @SuppressWarnings(UnusedFormalParameter)
     */
    protected function getRelatedCommits(object $object, string $action, AbstractConnector $connector): array
    {
        $variantsIds = array();
        foreach (static::getRelatedVariants($object) as $variant) {
            $variantsIds[] = (string) $variant->getId();
        }

        return array("Product" => $variantsIds);
    }
}
