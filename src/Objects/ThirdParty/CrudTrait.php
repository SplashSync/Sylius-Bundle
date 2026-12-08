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

namespace Splash\SyliusSplashPlugin\Objects\ThirdParty;

use Splash\Core\Client\Splash;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\CustomerRepository;
use Sylius\Component\Core\Model\CustomerInterface;

/**
 * Sylius Customers CRUD
 */
trait CrudTrait
{
    /**
     * Sylius Customers Repository (objects list & primary keys)
     *
     * @var CustomerRepository
     */
    protected CustomerRepository $repository;

    /**
     * Load Request Object
     *
     * @param string $objectId Object id
     */
    public function load(string $objectId): ?CustomerInterface
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();

        return $this->locator->getCustomerCrudManager()->load($objectId);
    }

    /**
     * Create Request Object
     */
    public function create(): ?CustomerInterface
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();
        //====================================================================//
        // Check Customer Email is given
        if (empty($this->in["email"]) || !is_string($this->in["email"])) {
            return Splash::log()->errNull("ErrLocalFieldMissing", __CLASS__, __FUNCTION__, "email");
        }

        return $this->locator->getCustomerCrudManager()->create($this->in["email"]);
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
        $this->locator->getCustomerCrudManager()->update($needed);

        return $this->getObjectIdentifier();
    }

    /**
     * {@inheritdoc}
     */
    public function delete(string $objectId): bool
    {
        return $this->locator->getCustomerCrudManager()->delete($objectId);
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
