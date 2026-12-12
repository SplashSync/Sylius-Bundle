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
use Sylius\Component\Taxonomy\Model\TaxonInterface;
use Sylius\Component\Taxonomy\Model\TaxonTranslationInterface;

/**
 * Commit Sylius Taxons Translations Changes on their Taxon
 */
#[AsEntityListener(event: Events::postPersist, entity: '%sylius.model.taxon_translation.class%')]
#[AsEntityListener(event: Events::postUpdate, entity: '%sylius.model.taxon_translation.class%')]
class TaxonTranslationListener extends AbstractTaxonRelatedListener
{
    /**
     * @inheritDoc
     */
    protected static function getClassMap(): array
    {
        return array(TaxonTranslationInterface::class => "Category");
    }

    /**
     * @inheritDoc
     */
    protected static function getRelatedTaxon(object $object): ?TaxonInterface
    {
        $taxon = ($object instanceof TaxonTranslationInterface) ? $object->getTranslatable() : null;

        return ($taxon instanceof TaxonInterface) ? $taxon : null;
    }
}
