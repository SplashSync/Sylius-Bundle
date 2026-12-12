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

namespace Splash\SyliusSplashPlugin\EventListener\Category;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Sylius\Component\Core\Model\TaxonImageInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;

/**
 * Commit Sylius Taxons Images Changes on their Taxon
 */
#[AsEntityListener(event: Events::postPersist, entity: '%sylius.model.taxon_image.class%')]
#[AsEntityListener(event: Events::postUpdate, entity: '%sylius.model.taxon_image.class%')]
#[AsEntityListener(event: Events::preRemove, entity: '%sylius.model.taxon_image.class%')]
class TaxonImageListener extends AbstractTaxonRelatedListener
{
    /**
     * @inheritDoc
     */
    protected static function getClassMap(): array
    {
        return array(TaxonImageInterface::class => "Category");
    }

    /**
     * @inheritDoc
     */
    protected static function getRelatedTaxon(object $object): ?TaxonInterface
    {
        $taxon = ($object instanceof TaxonImageInterface) ? $object->getOwner() : null;

        return ($taxon instanceof TaxonInterface) ? $taxon : null;
    }
}
