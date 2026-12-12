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

use Splash\Bundle\Models\AbstractConnector;
use Splash\SyliusSplashPlugin\EventListener\AbstractSyliusListener;
use Sylius\Component\Taxonomy\Model\TaxonInterface;

/**
 * Base Listener for Entities Related to Taxons
 *
 * These entities are not Splash objects: their changes are committed
 * as updates of the related Taxon (Splash Category Object).
 */
abstract class AbstractTaxonRelatedListener extends AbstractSyliusListener
{
    /**
     * Related Entity Created: Taxon Updated
     *
     * @inheritDoc
     */
    public function postPersist(object $subject): void
    {
        $this->postUpdate($subject);
    }

    /**
     * Related Entity Removed: Taxon Updated
     *
     * @inheritDoc
     */
    public function preRemove(object $subject): void
    {
        $this->postUpdate($subject);
    }

    /**
     * Get Taxon Related to a Changed Entity
     */
    abstract protected static function getRelatedTaxon(object $object): ?TaxonInterface;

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
     * Commit Related Taxon
     *
     * @inheritDoc
     *
     * @SuppressWarnings(UnusedFormalParameter)
     */
    protected function getRelatedCommits(object $object, string $action, AbstractConnector $connector): array
    {
        $taxonId = static::getRelatedTaxon($object)?->getId();

        return $taxonId ? array("Category" => array((string) $taxonId)) : array();
    }
}
