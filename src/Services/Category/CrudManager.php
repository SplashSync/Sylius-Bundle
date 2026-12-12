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

namespace Splash\SyliusSplashPlugin\Services\Category;

use Doctrine\ORM\EntityManagerInterface;
use Splash\Core\Client\Splash;
use Splash\Core\Helpers\ObjectsHelper;
use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Taxonomy\Repository\TaxonRepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Categories CRUD Manager
 * Manage Create / Load / Delete & Tree of Sylius Taxons
 */
class CrudManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly TaxonRepositoryInterface $taxonRepository,
        private readonly FactoryInterface $taxonFactory,
        private readonly EntityManagerInterface $taxonManager,
        private readonly ConfigurationManager $configuration,
    ) {
    }

    //====================================================================//
    // CRUD
    //====================================================================//

    /**
     * Load Taxon by Id
     *
     * @param string $objectId Taxon Id
     */
    public function load(string $objectId): ?TaxonInterface
    {
        $taxon = $this->taxonRepository->find($objectId);
        if (!$taxon instanceof TaxonInterface) {
            Splash::log()->errTrace('Unable to load Category '.$objectId);

            return null;
        }

        return $taxon;
    }

    /**
     * Create a New Taxon: Name is Required, Code is Generated if Not Given
     *
     * @param string      $name Taxon Name, in Default Locale
     * @param null|string $code Taxon Code
     */
    public function create(string $name, ?string $code): ?TaxonInterface
    {
        //====================================================================//
        // Check Name is Given
        if (empty($name)) {
            return Splash::log()->errNull("ErrLocalFieldMissing", __CLASS__, __FUNCTION__, "name");
        }
        //====================================================================//
        // Create New Taxon, in Default Locale
        $locale = $this->configuration->getLocale();
        /** @var TaxonInterface $taxon */
        $taxon = $this->taxonFactory->createNew();
        $taxon->setCurrentLocale($locale);
        $taxon->setFallbackLocale($locale);
        $taxon->setCode($code ?: $this->generateCode($name));
        $taxon->setName($name);
        $taxon->setSlug($this->generateSlug($name, $locale));
        $taxon->setEnabled(true);
        //====================================================================//
        // Persist New Taxon
        $this->taxonManager->persist($taxon);
        $this->taxonManager->flush();

        return $taxon;
    }

    /**
     * Save Taxon Changes
     *
     * @param bool $needed Is This Update Needed
     */
    public function update(bool $needed): void
    {
        if ($needed) {
            $this->taxonManager->flush();
        }
    }

    /**
     * Delete a Taxon: Taxons with Children are NOT Deleted
     *
     * Sylius taxons tree deletes children with their parent:
     * deleting a parent category would silently delete the whole branch.
     *
     * @param string $objectId Taxon Id
     */
    public function delete(string $objectId): bool
    {
        //====================================================================//
        // Try Loading Object to Check if Exists
        $taxon = $this->taxonRepository->find($objectId);
        if (!$taxon instanceof TaxonInterface) {
            return true;
        }
        //====================================================================//
        // Refuse to Delete a Category with Sub-Categories
        if ($taxon->hasChildren()) {
            return Splash::log()->errTrace(sprintf(
                "Category %s has sub-categories: delete them first.",
                $taxon->getCode()
            ));
        }
        //====================================================================//
        // Delete Taxon
        $this->taxonManager->remove($taxon);
        $this->taxonManager->flush();

        return true;
    }

    //====================================================================//
    // TREE
    //====================================================================//

    /**
     * Update Taxon Parent from a Splash Object Id
     *
     * Empty parent makes it a root category. A parent that is the taxon
     * itself or one of its sub-categories is refused: it would break the tree.
     *
     * @param TaxonInterface $taxon    Sylius Taxon
     * @param null|string    $parentId Splash Category Object Id
     *
     * @return bool True if Parent was Modified
     */
    public function setParent(TaxonInterface $taxon, ?string $parentId): bool
    {
        //====================================================================//
        // Load New Parent
        $parent = null;
        if (!empty($parentId)) {
            $parent = $this->taxonRepository->find((string) ObjectsHelper::id($parentId));
            if (!$parent instanceof TaxonInterface) {
                return Splash::log()->errTrace("Unable to load parent Category ".$parentId);
            }
        }
        //====================================================================//
        // Compare Parents
        if ($taxon->getParent() === $parent) {
            return false;
        }
        //====================================================================//
        // Refuse Loops in Categories Tree
        if ($parent && self::isInBranch($parent, $taxon)) {
            return Splash::log()->errTrace(sprintf(
                "Category %s cannot be moved under itself or its sub-categories.",
                $taxon->getCode()
            ));
        }
        //====================================================================//
        // Move Taxon
        $taxon->getParent()?->removeChild($taxon);
        if ($parent) {
            $parent->addChild($taxon);
        }
        $taxon->setParent($parent);

        return true;
    }

    /**
     * Get Existing Categories as Parent Choices
     *
     * Splash Object Ids as keys, full path names as labels. Choices are built
     * with fields definitions: categories created later are not proposed.
     *
     * @return array<string, string>
     */
    public function getParentChoices(): array
    {
        $choices = array();
        foreach ($this->taxonRepository->findAll() as $taxon) {
            if (!$taxon instanceof TaxonInterface) {
                continue;
            }
            $objectId = ObjectsHelper::encode("Category", (string) $taxon->getId());
            if ($objectId) {
                $choices[$objectId] = (string) ($taxon->getFullname(" / ") ?: $taxon->getCode());
            }
        }

        return $choices;
    }

    /**
     * Generate a Unique Taxon Slug from its Name
     *
     * @param string $name   Taxon Name
     * @param string $locale Locale Code
     */
    public function generateSlug(string $name, string $locale): string
    {
        $base = (new AsciiSlugger())->slug($name)->lower()->toString() ?: "category";
        $slug = $base;
        while ($this->taxonRepository->findOneBySlug($slug, $locale)) {
            $slug = $base."-".substr(uniqid(), -6);
        }

        return $slug;
    }

    //====================================================================//
    // PRIVATE METHODS
    //====================================================================//

    /**
     * Check if a Taxon is the Searched Taxon or one of its Sub-Categories
     *
     * @param TaxonInterface $taxon    Candidate Taxon
     * @param TaxonInterface $searched Branch Root Taxon
     */
    private static function isInBranch(TaxonInterface $taxon, TaxonInterface $searched): bool
    {
        for ($current = $taxon; null !== $current; $current = $current->getParent()) {
            if ($current === $searched) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate a Unique Taxon Code from its Name
     *
     * @param string $name Taxon Name
     */
    private function generateCode(string $name): string
    {
        $base = (new AsciiSlugger())->slug($name, "_")->lower()->toString() ?: "category";
        $code = $base;
        while ($this->taxonRepository->findOneBy(array("code" => $code))) {
            $code = $base."_".substr(uniqid(), -6);
        }

        return $code;
    }
}
