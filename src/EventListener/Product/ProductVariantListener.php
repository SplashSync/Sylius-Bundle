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

use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Splash\SyliusSplashPlugin\EventListener\AbstractSyliusListener;
use Sylius\Component\Core\Model\ProductVariantInterface;

/**
 * Commit Sylius Product Variants Changes: Splash Product Object
 */
#[AsEntityListener(event: Events::postPersist, entity: '%sylius.model.product_variant.class%')]
#[AsEntityListener(event: Events::postUpdate, entity: '%sylius.model.product_variant.class%')]
#[AsEntityListener(event: Events::preRemove, entity: '%sylius.model.product_variant.class%')]
class ProductVariantListener extends AbstractSyliusListener
{
    /**
     * @inheritDoc
     */
    protected static function getClassMap(): array
    {
        return array(ProductVariantInterface::class => "Product");
    }
}
