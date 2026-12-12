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

namespace Splash\SyliusSplashPlugin\Services\Product;

use ArrayObject;
use Splash\Core\Client\Splash;
use Splash\Core\Helpers\ObjectsHelper;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductTaxonInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Taxonomy\Repository\TaxonRepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Products Categories Manager
 * Read & Write Sylius Product Taxons & Main Taxon
 */
class TaxonsManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly TaxonRepositoryInterface $taxonRepository,
        private readonly FactoryInterface $productTaxonFactory,
    ) {
    }

    /**
     * Get Product Taxons, in Product Taxons Order
     *
     * @param ProductInterface $product Sylius Product
     *
     * @return TaxonInterface[]
     */
    public function getTaxons(ProductInterface $product): array
    {
        $taxons = array();
        foreach ($product->getProductTaxons() as $productTaxon) {
            $taxon = $productTaxon->getTaxon();
            if ($taxon instanceof TaxonInterface) {
                $taxons[] = $taxon;
            }
        }

        return $taxons;
    }

    /**
     * Check if Taxon is the Product Main Taxon
     *
     * @param ProductInterface $product Sylius Product
     * @param TaxonInterface   $taxon   Sylius Taxon
     */
    public function isMainTaxon(ProductInterface $product, TaxonInterface $taxon): bool
    {
        return $product->getMainTaxon() === $taxon;
    }

    /**
     * Set Product Taxons from Received Categories List
     *
     * Received list is the complete list of the product categories.
     * The first category flagged as default becomes the product main taxon.
     *
     * @param ProductInterface         $product Sylius Product
     * @param array<array|ArrayObject> $items   Received Categories List Items
     *
     * @return bool True if Product was Modified
     */
    public function setTaxons(ProductInterface $product, array $items): bool
    {
        //====================================================================//
        // Load Received Taxons
        $taxons = array();
        $mainTaxon = null;
        $hasDefaultFlags = false;
        foreach ($items as $item) {
            $taxon = $this->loadTaxon($item["category"] ?? null);
            if (!$taxon) {
                continue;
            }
            $taxons[(int) $taxon->getId()] = $taxon;
            if (isset($item["default"])) {
                $hasDefaultFlags = true;
                $mainTaxon ??= (!empty($item["default"]) ? $taxon : null);
            }
        }
        //====================================================================//
        // Update Product Taxons
        $updated = $this->removeProductTaxons($product, $taxons);
        $updated = $this->addProductTaxons($product, $taxons) || $updated;
        //====================================================================//
        // Update Product Main Taxon
        if ($hasDefaultFlags && ($product->getMainTaxon() !== $mainTaxon)) {
            $product->setMainTaxon($mainTaxon);
            $updated = true;
        }

        return $updated;
    }

    /**
     * Remove Product Taxons Not in Received List
     *
     * @param ProductInterface           $product Sylius Product
     * @param array<int, TaxonInterface> $taxons  Received Taxons, Indexed by Id
     *
     * @return bool True if Product was Modified
     */
    private function removeProductTaxons(ProductInterface $product, array $taxons): bool
    {
        $updated = false;
        foreach ($product->getProductTaxons()->toArray() as $productTaxon) {
            $taxon = $productTaxon->getTaxon();
            if ($taxon && isset($taxons[(int) $taxon->getId()])) {
                continue;
            }
            $product->removeProductTaxon($productTaxon);
            $updated = true;
        }

        return $updated;
    }

    /**
     * Add Received Taxons Not Already Linked to Product
     *
     * @param ProductInterface           $product Sylius Product
     * @param array<int, TaxonInterface> $taxons  Received Taxons, Indexed by Id
     *
     * @return bool True if Product was Modified
     */
    private function addProductTaxons(ProductInterface $product, array $taxons): bool
    {
        $updated = false;
        foreach ($taxons as $taxon) {
            if ($product->hasTaxon($taxon)) {
                continue;
            }
            /** @var ProductTaxonInterface $productTaxon */
            $productTaxon = $this->productTaxonFactory->createNew();
            $productTaxon->setProduct($product);
            $productTaxon->setTaxon($taxon);
            $product->addProductTaxon($productTaxon);
            $updated = true;
        }

        return $updated;
    }

    /**
     * Load Taxon from a Splash Category Object Id
     *
     * @param mixed $objectId Splash Category Object Id
     */
    private function loadTaxon(mixed $objectId): ?TaxonInterface
    {
        if (empty($objectId) || !is_string($objectId)) {
            return null;
        }
        $taxon = $this->taxonRepository->find((string) ObjectsHelper::id($objectId));
        if (!$taxon instanceof TaxonInterface) {
            Splash::log()->war("Unable to load Category ".$objectId);

            return null;
        }

        return $taxon;
    }
}
