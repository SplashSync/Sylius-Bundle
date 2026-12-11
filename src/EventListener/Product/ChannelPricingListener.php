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
use Sylius\Component\Core\Model\ChannelPricingInterface;

/**
 * Commit Sylius Channel Prices Updates on their Product Variant
 */
#[AsEntityListener(event: Events::postUpdate, entity: '%sylius.model.channel_pricing.class%')]
class ChannelPricingListener extends AbstractVariantsRelatedListener
{
    /**
     * @inheritDoc
     */
    protected static function getClassMap(): array
    {
        return array(ChannelPricingInterface::class => "Product");
    }

    /**
     * @inheritDoc
     */
    protected static function getRelatedVariants(object $object): iterable
    {
        $variant = ($object instanceof ChannelPricingInterface) ? $object->getProductVariant() : null;

        return $variant ? array($variant) : array();
    }
}
