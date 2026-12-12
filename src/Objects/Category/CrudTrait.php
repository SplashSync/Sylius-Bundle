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

use Splash\Core\Client\Splash;
use Sylius\Component\Core\Model\TaxonInterface;

/**
 * Sylius Taxon CRUD Functions
 */
trait CrudTrait
{
    /**
     * Load Request Object
     *
     * @param string $objectId Object id
     */
    public function load(string $objectId): ?TaxonInterface
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();

        return $this->locator->getCategoryCrudManager()->load($objectId);
    }

    /**
     * Create Request Object
     */
    public function create(): ?TaxonInterface
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();
        //====================================================================//
        // Check Category Name is given
        $name = $this->in["name"] ?? null;
        if (empty($name) || !is_string($name)) {
            return Splash::log()->errNull("ErrLocalFieldMissing", __CLASS__, __FUNCTION__, "name");
        }
        $code = $this->in["code"] ?? null;

        return $this->locator->getCategoryCrudManager()->create($name, is_string($code) ? $code : null);
    }

    /**
     * Update Request Object
     *
     * @param bool $needed Is This Update Needed
     *
     * @return null|string Object ID
     */
    public function update(bool $needed): ?string
    {
        $this->locator->getCategoryCrudManager()->update($needed);

        return $this->getObjectIdentifier();
    }

    /**
     * {@inheritdoc}
     */
    public function delete(string $objectId): bool
    {
        return $this->locator->getCategoryCrudManager()->delete($objectId);
    }

    /**
     * {@inheritdoc}
     */
    public function getObjectIdentifier(): ?string
    {
        if (empty($this->object)) {
            return null;
        }

        return (string) $this->object->getId();
    }
}
