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

namespace Splash\SyliusSplashPlugin\Tests\Core;

use PHPUnit\Framework\Assert;
use Splash\Core\Components\CommitsManager;
use Splash\Core\Helpers\ObjectsHelper;
use Splash\SyliusSplashPlugin\Phpunit\SyliusEntitiesTrait;
use Splash\SyliusSplashPlugin\Services\Category\CrudManager as CategoryCrudManager;
use Splash\SyliusSplashPlugin\Services\Product\TaxonsManager;
use Sylius\Component\Core\Model\TaxonInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Test Splash Categories: Commits & Tree Protection
 */
class Unit12CategoriesCommitsTest extends KernelTestCase
{
    use SyliusEntitiesTrait;

    /**
     * Taxon Translation Change is Committed on its Category
     */
    public function testTaxonTranslationCommitsCategory(): void
    {
        $taxon = $this->getTaxon(false);
        CommitsManager::reset();
        //====================================================================//
        // Update Taxon Name
        $taxon->setName(uniqid("Splash Category "));
        $this->getEntityManager()->flush();
        //====================================================================//
        // Category Committed
        Assert::assertTrue($this->isCommitted("Category", (string) $taxon->getId()));
    }

    /**
     * Product Categories Changes are Committed on all Product Variants
     */
    public function testProductTaxonCommitsVariants(): void
    {
        $product = $this->getProduct();
        $taxon = $this->getTaxon(false);
        $manager = $this->getSyliusService(TaxonsManager::class);
        Assert::assertInstanceOf(TaxonsManager::class, $manager);
        $categoryId = (string) ObjectsHelper::encode("Category", (string) $taxon->getId());
        //====================================================================//
        // Link & Unlink Category: Variants Committed Each Time
        foreach (array(true, false) as $linked) {
            $items = array_filter(array_map(
                static fn (TaxonInterface $current) => (string) ObjectsHelper::encode(
                    "Category",
                    (string) $current->getId()
                ),
                $manager->getTaxons($product)
            ), static fn (string $current) => $current != $categoryId);
            if ($linked) {
                $items[] = $categoryId;
            }
            CommitsManager::reset();
            Assert::assertTrue($manager->setTaxons($product, array_map(
                static fn (string $current) => array("category" => $current),
                array_values($items)
            )));
            $this->getEntityManager()->flush();
            Assert::assertSame($linked, $product->hasTaxon($taxon));
            foreach ($product->getVariants() as $variant) {
                Assert::assertTrue($this->isCommitted("Product", (string) $variant->getId()));
            }
        }
    }

    /**
     * Product Main Taxon is the First Category Flagged as Default
     */
    public function testProductMainTaxonIsFirstDefault(): void
    {
        $product = $this->getProduct();
        $first = $this->getTaxon(false);
        $second = $this->getTaxon(true);
        Assert::assertNotSame($first->getId(), $second->getId());
        $manager = $this->getSyliusService(TaxonsManager::class);
        Assert::assertInstanceOf(TaxonsManager::class, $manager);
        $firstId = (string) ObjectsHelper::encode("Category", (string) $first->getId());
        $secondId = (string) ObjectsHelper::encode("Category", (string) $second->getId());
        //====================================================================//
        // Two Defaults => First One is the Main Taxon
        $manager->setTaxons($product, array(
            array("category" => $firstId, "default" => false),
            array("category" => $secondId, "default" => true),
            array("category" => $firstId, "default" => true),
        ));
        $this->getEntityManager()->flush();
        Assert::assertSame($second, $product->getMainTaxon());
        Assert::assertTrue($manager->isMainTaxon($product, $second));
        Assert::assertFalse($manager->isMainTaxon($product, $first));
        //====================================================================//
        // No Default Flags => Main Taxon is Kept
        $manager->setTaxons($product, array(
            array("category" => $firstId),
            array("category" => $secondId),
        ));
        $this->getEntityManager()->flush();
        Assert::assertSame($second, $product->getMainTaxon());
        //====================================================================//
        // Defaults All False => No Main Taxon
        $manager->setTaxons($product, array(
            array("category" => $firstId, "default" => false),
        ));
        $this->getEntityManager()->flush();
        Assert::assertNull($product->getMainTaxon());
        Assert::assertFalse($product->hasTaxon($second));
    }

    /**
     * Categories with Sub-Categories are Not Deleted
     */
    public function testCategoryWithChildrenIsNotDeleted(): void
    {
        $taxon = $this->getTaxon(true);
        $manager = $this->getSyliusService(CategoryCrudManager::class);
        Assert::assertInstanceOf(CategoryCrudManager::class, $manager);
        //====================================================================//
        // Delete is Refused & Category Still Exists
        Assert::assertFalse($manager->delete((string) $taxon->getId()));
        Assert::assertInstanceOf(TaxonInterface::class, $manager->load((string) $taxon->getId()));
    }
}
