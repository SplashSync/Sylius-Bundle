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

namespace Splash\SyliusSplashPlugin\Phpunit;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use Splash\Core\Components\CommitsManager;
use Splash\Core\Dictionary\SplOperations;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Webmozart\Assert\Assert;

/**
 * Access to Sylius Entities & Splash Commits from Kernel Test Cases
 */
trait SyliusEntitiesTrait
{
    use SyliusContainerTrait;

    /**
     * Check if an Object Update was Committed in this Session
     */
    protected function isCommitted(string $objectType, string $objectId): bool
    {
        foreach (CommitsManager::getSessionCommitted() as $commit) {
            if (($objectType != $commit["type"]) || (SplOperations::UPDATE != $commit["action"])) {
                continue;
            }
            if (in_array($objectId, array_map("strval", (array) $commit["id"]), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get Doctrine Entity Manager
     */
    protected function getEntityManager(): EntityManagerInterface
    {
        $entityManager = $this->getSyliusService("doctrine.orm.entity_manager");
        Assert::isInstanceOf($entityManager, EntityManagerInterface::class);

        return $entityManager;
    }

    /**
     * Get a Sylius Customer
     */
    protected function getCustomer(): CustomerInterface
    {
        $customer = $this->getRepository("sylius.repository.customer")->findOneBy(array());
        Assert::isInstanceOf($customer, CustomerInterface::class);

        return $customer;
    }

    /**
     * Get a Sylius Product with Variants
     */
    protected function getProduct(): ProductInterface
    {
        $product = $this->getRepository("sylius.repository.product")->findOneBy(array());
        Assert::isInstanceOf($product, ProductInterface::class);

        return $product;
    }

    /**
     * Get a Sylius Taxon, With or Without Sub-Categories
     */
    protected function getTaxon(bool $withChildren): TaxonInterface
    {
        foreach ($this->getRepository("sylius.repository.taxon")->findAll() as $taxon) {
            if (($taxon instanceof TaxonInterface) && ($withChildren == $taxon->hasChildren())) {
                return $taxon;
            }
        }

        throw new \RuntimeException("No Sylius Taxon Found");
    }

    /**
     * Get a Sylius Repository from Test Container
     *
     * @return ObjectRepository<object>
     */
    private function getRepository(string $serviceId): ObjectRepository
    {
        $repository = $this->getSyliusService($serviceId);
        Assert::isInstanceOf($repository, ObjectRepository::class);

        return $repository;
    }
}
