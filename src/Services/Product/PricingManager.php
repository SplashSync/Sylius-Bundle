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
use Exception;
use Splash\Core\Client\Splash;
use Splash\SyliusSplashPlugin\Helpers\PriceBuilder;
use Splash\SyliusSplashPlugin\Services\System\ChannelsManager;
use Splash\SyliusSplashPlugin\Services\System\TaxManager;
use Sylius\Component\Core\Model\ChannelInterface as Channel;
use Sylius\Component\Core\Model\ChannelPricingInterface as ChannelPricing;
use Sylius\Component\Core\Model\ProductVariantInterface as Variant;
use Sylius\Component\Taxation\Model\TaxRateInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Product Pricing Manager
 * Manage Access to Products Variants Channels
 */
class PricingManager
{
    /**
     * Product was Updated
     */
    private bool $updated = false;

    /**
     * Service Constructor
     */
    public function __construct(
        private readonly Manager $channelPricingManager,
        private readonly FactoryInterface $channelPricingFactory,
        private readonly TaxManager $taxManager,
        private readonly ChannelsManager $channels,
    ) {
    }

    /**
     * Get Product Tax Rate for Default Channel
     *
     * @throws Exception
     */
    public function getDefaultRate(Variant $variant): ?TaxRateInterface
    {
        return $this->taxManager->getChannelTaxRate($variant);
    }

    /**
     * Get Product Price on a Channel
     *
     * @throws Exception
     *
     * @return null|array<string, null|scalar>
     */
    public function getChannelPrice(Variant $variant, Channel $channel, bool $original): ?array
    {
        //====================================================================//
        // Retrieve Price Currency
        $currency = $channel->getBaseCurrency();
        //====================================================================//
        // Identify Default Channel Price
        $price = 0;
        $channelPrice = $variant->getChannelPricingForChannel($channel);
        if ($channelPrice) {
            $price = $original ? $channelPrice->getOriginalPrice() : $channelPrice->getPrice();
        }

        //====================================================================//
        // Encode Splash Price Array
        return PriceBuilder::toPrice(
            (int) $price,
            $currency ? (string) $currency->getCode() : "",
            $this->taxManager->getChannelTaxRate($variant, $channel),
        );
    }

    /**
     * Update Variant Channel Price
     *
     * Only the default channel selling price updates the variant tax category.
     * Other channels prices & original prices are stored with the rate
     * resolved in their channel tax zone (tax included or excluded).
     * In CI/CD mode, every price updates the tax category (validator tests
     * write each price field alone, VAT included).
     *
     * @throws Exception
     *
     * @SuppressWarnings(CyclomaticComplexity)
     * @SuppressWarnings(NPathComplexity)
     */
    public function setChannelPrice(Variant $variant, Channel $channel, bool $original, ?array $fieldData): bool
    {
        $this->updated = false;
        if (!is_iterable($fieldData) || !isset($fieldData["ht"])) {
            return false;
        }
        //====================================================================//
        // Identify Default Channel Price
        $channelPrice = null;
        if ($variant->hasChannelPricingForChannel($channel)) {
            $channelPrice = $variant->getChannelPricingForChannel($channel);
        }
        //====================================================================//
        // Create Channel Price if Not Defined
        if (!$channelPrice) {
            $channelPrice = $this->createChannelPrice($variant, $channel);
            $this->updated = true;
        }
        //====================================================================//
        // Tax Rate: Tax Category only Updated by Default Channel Price
        $taxRate = $this->isTaxCategoryWriter($channel, $original)
            ? $this->updateTaxCategory($variant, $fieldData)
            : $this->taxManager->getChannelTaxRate($variant, $channel)
        ;
        //====================================================================//
        // Init Channel Price
        $newPrice = ($taxRate && $taxRate->isIncludedInPrice())
            ? (int) (round($fieldData["ttc"] * 100))
            : (int) (round($fieldData["ht"] * 100))
        ;
        //====================================================================//
        // Get Current Price
        $currentPrice = $original ? $channelPrice->getOriginalPrice() : $channelPrice->getPrice();
        //====================================================================//
        // Compare Channel Price
        if ($newPrice == $currentPrice) {
            return $this->updated;
        }
        //====================================================================//
        // Update Product Price
        $original
            ? $channelPrice->setOriginalPrice($newPrice)
            : $channelPrice->setPrice($newPrice)
        ;

        return true;
    }

    /**
     * Check if a Price Field Updates the Variant Tax Category
     *
     * @throws Exception
     */
    private function isTaxCategoryWriter(Channel $channel, bool $original): bool
    {
        if (Splash::isCiCdMode()) {
            return true;
        }

        return !$original && $this->channels->isDefaultChannel($channel);
    }

    /**
     * Create a new Variant Channel Price
     */
    private function createChannelPrice(Variant $variant, Channel $channel): ChannelPricing
    {
        //====================================================================//
        // Create New Channel Pricing from Factory
        /** @var ChannelPricing $channelPrice */
        $channelPrice = $this->channelPricingFactory->createNew();
        $channelPrice->setChannelCode($channel->getCode());
        $channelPrice->setProductVariant($variant);
        $channelPrice->setPrice(0);
        $channelPrice->setOriginalPrice(0);
        $variant->addChannelPricing($channelPrice);
        $this->channelPricingManager->persist($channelPrice);

        return $channelPrice;
    }

    /**
     * Get Product Closest Tax Rate for Default Channel
     *
     * @throws Exception
     */
    private function updateTaxCategory(Variant $variant, array $fieldData): ?TaxRateInterface
    {
        //====================================================================//
        // Identify Best Tax Rate
        $taxRate = $this->taxManager->getClosestTaxRate($variant, $fieldData["vat"] ?? null);
        //====================================================================//
        // No Tax Rate
        if (!$taxRate && !empty($variant->getTaxCategory())) {
            $variant->setTaxCategory(null);
            $this->updated = true;
        }
        //====================================================================//
        // Tax Rate Changed
        if ($taxRate && ($taxRate->getCategory() !== $variant->getTaxCategory())) {
            $variant->setTaxCategory($taxRate->getCategory());
            $this->updated = true;
        }

        return $taxRate;
    }
}
