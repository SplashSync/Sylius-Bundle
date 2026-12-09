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

use Doctrine\ORM\EntityManagerInterface as Manager;
use Doctrine\ORM\EntityRepository;
use Splash\Core\Client\Splash;
use Splash\Core\Helpers\ObjectsHelper;
use Splash\SyliusSplashPlugin\Services\System\ChannelsManager;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\ProductVariantRepository as Variants;
use Sylius\Component\Core\Model\ProductInterface as Product;
use Sylius\Component\Core\Model\ProductVariantInterface as CoreVariant;
use Sylius\Component\Core\Repository\ProductRepositoryInterface as Products;
use Sylius\Component\Product\Factory\ProductFactoryInterface;
use Sylius\Component\Product\Factory\ProductVariantFactoryInterface;
use Sylius\Component\Product\Model\ProductVariantInterface as Variant;

/**
 * Product CRUD Manager
 * Manage Create / Load / Update / Delete for Products Variants
 */
class CrudManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly Manager $productManager,
        private readonly Products $productRepository,
        private readonly Variants $productVariantRepository,
        private readonly ProductFactoryInterface $productFactory,
        private readonly ProductVariantFactoryInterface $productVariantFactory,
        private readonly ChannelsManager $channels,
        private readonly EntityRepository $channelPricingLogEntryRepository,
    ) {
    }

    /**
     * Find a Product Variant by SKU (Sylius Variant Code)
     */
    public function findVariantBySku(string $sku): ?CoreVariant
    {
        $variant = $this->productVariantRepository->findOneBy(array("code" => $sku));

        return ($variant instanceof CoreVariant) ? $variant : null;
    }

    /**
     * Load Product Variant
     *
     * @param string $objectId Product Variant Id
     *
     * @return null|Variant
     */
    public function loadVariant(string $objectId): ?Variant
    {
        //====================================================================//
        // Search in Repository
        $variant = $this->productVariantRepository->find($objectId);
        //====================================================================//
        // Check Object Entity was Found
        if (!$variant instanceof Variant) {
            Splash::log()->errTrace('Unable to load Product variant '.$objectId);

            return null;
        }

        return $variant;
    }

    /**
     * Create Request Object
     *
     * @param array<string, mixed> $inputs Objects Input Array
     *
     * @return null|Variant
     */
    public function createVariant(array $inputs): ?Variant
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();
        //====================================================================//
        // Check Required Fields are given
        if (!$this->isReadyToCreate($inputs)) {
            return null;
        }
        //====================================================================//
        // Load Variant Base Product if Found
        $baseProduct = $this->getBaseProduct($inputs);
        if ($baseProduct instanceof Product) {
            //====================================================================//
            // Create a Variant
            /** @var Variant $variant */
            $variant = $this->productVariantFactory->createForProduct($baseProduct);
            $baseProduct->addVariant($variant);
            //====================================================================//
            // Persist New Variant
            $this->productManager->persist($variant);

            //====================================================================//
            // Return New Variant
            return $variant;
        }
        //====================================================================//
        // Create a Product
        /** @var Product $newProduct */
        $newProduct = $this->productFactory->createWithVariant();
        //====================================================================//
        // Setup Product Channel
        $newProduct->addChannel($this->channels->getDefaultChannel());
        //====================================================================//
        // Persist New Product
        $this->productManager->persist($newProduct);

        //====================================================================//
        // Return a Product First Variant
        return  $newProduct->getVariants()->first() ?: null;
    }

    /**
     * Update Request Object
     *
     * @param bool $needed        Is This Variant Update Needed
     * @param bool $neededProduct Is This Product Update Needed
     */
    public function update(bool $needed, bool $neededProduct): void
    {
        //====================================================================//
        // Save All Product Changes
        if ($needed || $neededProduct) {
            $this->productManager->flush();
        }
    }

    /**
     * Delete Product Variant & Prodcut if Last Variant
     *
     * @param string $objectId
     *
     * @return bool
     */
    public function delete(string $objectId = null): bool
    {
        //====================================================================//
        // Try Loading Object to Check if Exists
        $variant = $this->loadVariant((string) $objectId);
        if (!$variant) {
            return true;
        }
        //====================================================================//
        // Load Product from Variant
        $product = $variant->getProduct();
        if (!$product) {
            return false;
        }
        //====================================================================//
        // Last Variant => Product Images are Removed with the Variant
        $isLastVariant = ($product->getVariants()->count() <= 1);
        if ($isLastVariant && $product instanceof Product) {
            $this->removeProductImages($product);
        }
        //====================================================================//
        // Delete Product Variant from Product (with its price history)
        $this->removePricingLogEntries($variant);
        $product->removeVariant($variant);
        $this->productVariantRepository->remove($variant);
        //====================================================================//
        // Last Variant => Delete the Product, in a second flush: variants &
        // images are sortable by product (Gedmo), their positions are updated
        // after removal, while the product still has its identifier.
        if ($isLastVariant) {
            $this->productRepository->remove($product);
        }

        return true;
    }

    /**
     * Check if Enough Inputs for Create
     *
     * @param array<string, mixed> $inputs Objects Input Array
     *
     * @return bool
     */
    private function isReadyToCreate(array $inputs): bool
    {
        //====================================================================//
        // Check Product SKU / Code is given
        if (empty($inputs["code"])) {
            return Splash::log()->err("ErrLocalFieldMissing", __CLASS__, __FUNCTION__, "code");
        }
        //====================================================================//
        // Check Product Name is given
        if (empty($inputs["name"])) {
            return Splash::log()->err("ErrLocalFieldMissing", __CLASS__, __FUNCTION__, "name");
        }

        return true;
    }

    /**
     * Search for Base Product by Given Existing Variants Ids
     *
     * @param array<string, mixed> $inputs Objects Input Array
     *
     * @return null|Product
     */
    private function getBaseProduct(array $inputs): ?Product
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();
        //====================================================================//
        // Check Variants Array is Here
        if (!isset($inputs["variants"])) {
            return null;
        }
        $variants = $inputs["variants"];
        //====================================================================//
        // Check Name is Array
        if (!is_iterable($variants) || empty($variants)) {
            return null;
        }
        //====================================================================//
        // For Each Available Variants
        foreach ($variants as $variant) {
            if (!is_array($variant)) {
                continue;
            }
            //====================================================================//
            // Check Product Searched Product
            $baseProduct = $this->isBaseProduct($variant);
            if ($baseProduct instanceof Product) {
                return $baseProduct;
            }
        }

        return null;
    }

    /**
     * Is Base Product by Given Existing Variants Ids
     *
     * @param array<mixed> $variant Variant Input Array
     *
     * @return null|Product
     */
    private function isBaseProduct(array $variant): ?Product
    {
        //====================================================================//
        // Check Product Id is here
        if (!isset($variant["id"]) || !is_string($variant["id"])) {
            return null;
        }
        //====================================================================//
        // Extract Variable Product Id
        $baseVariantId = ObjectsHelper::id($variant["id"]);
        if (!$baseVariantId) {
            return null;
        }
        //====================================================================//
        // Load Base Product
        $baseVariant = $this->productVariantRepository->find($baseVariantId);
        if (!($baseVariant instanceof Variant)) {
            return null;
        }
        $baseProduct = $baseVariant->getProduct();
        if (!($baseProduct instanceof Product)) {
            return null;
        }

        return $baseProduct;
    }

    /**
     * Remove All Images of a Product (Flushed with the Last Variant Removal)
     */
    private function removeProductImages(Product $product): void
    {
        foreach ($product->getImages()->toArray() as $image) {
            $product->removeImage($image);
            $this->productManager->remove($image);
        }
    }

    /**
     * Remove Price History Log Entries of a Product Variant
     *
     * Rows are deleted by the database with their channel pricing, but the
     * entities would stay managed: their persist cascade would then re-insert
     * the removed channel pricing, variant and product on the next flush.
     * Removed in the same flush as the variant, before their channel pricing.
     */
    private function removePricingLogEntries(Variant $variant): void
    {
        if (!$variant instanceof CoreVariant || $variant->getChannelPricings()->isEmpty()) {
            return;
        }
        $logEntries = $this->channelPricingLogEntryRepository->findBy(array(
            "channelPricing" => $variant->getChannelPricings()->toArray(),
        ));
        foreach ($logEntries as $logEntry) {
            $this->productManager->remove($logEntry);
        }
    }
}
