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
use Sylius\Component\Core\Model\ProductTaxonInterface;

/**
 * Commit Sylius Products Categories Changes on all Product Variants
 *
 * Product taxons are created & removed when categories are linked to a product:
 * they are committed as updates of the product variants.
 */
#[AsEntityListener(event: Events::postPersist, entity: '%sylius.model.product_taxon.class%')]
#[AsEntityListener(event: Events::postUpdate, entity: '%sylius.model.product_taxon.class%')]
#[AsEntityListener(event: Events::preRemove, entity: '%sylius.model.product_taxon.class%')]
class ProductTaxonListener extends AbstractVariantsRelatedListener
{
    /**
     * Product Taxon Created: Product Variants Updated
     *
     * @inheritDoc
     */
    public function postPersist(object $subject): void
    {
        $this->postUpdate($subject);
    }

    /**
     * Product Taxon Removed: Product Variants Updated
     *
     * @inheritDoc
     */
    public function preRemove(object $subject): void
    {
        $this->postUpdate($subject);
    }

    /**
     * @inheritDoc
     */
    protected static function getClassMap(): array
    {
        return array(ProductTaxonInterface::class => "Product");
    }

    /**
     * @inheritDoc
     */
    protected static function getRelatedVariants(object $object): iterable
    {
        $product = ($object instanceof ProductTaxonInterface) ? $object->getProduct() : null;

        return $product ? $product->getVariants() : array();
    }
}
