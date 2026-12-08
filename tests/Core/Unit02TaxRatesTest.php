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

namespace Test\Splash\SyliusSplashPlugin\Core;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Assert;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Sylius\Component\Addressing\Model\ZoneInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxRateInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Sylius\Component\Taxation\Model\TaxCategoryInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Channels Tax Rates: a 20% VAT Rate must be Available
 *
 * Splash writes the variant tax category from the default channel price,
 * searching rates in the default channel tax zone. Created here when missing,
 * so that the validator can test tax categories updates (test VAT = 20%).
 */
class Unit02TaxRatesTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Test VAT Rate
     */
    const VAT = 20.0;

    /**
     * Test Tax Category & Rate Code
     */
    const CODE = "splash_vat_20";

    /**
     * Default Channel has a Default Tax Zone
     */
    public function testDefaultTaxZone(): void
    {
        $channel = $this->getChannelsManager()->getDefaultChannel();
        Assert::assertNotNull(
            $channel->getDefaultTaxZone(),
            sprintf("Default Channel %s has no Default Tax Zone", $channel->getCode())
        );
    }

    /**
     * A 20% VAT Rate is Available in Default Tax Zone
     *
     * @depends testDefaultTaxZone
     */
    public function testDefaultVatRate(): void
    {
        //====================================================================//
        // Ensure Test Tax Rate Exists
        if (!$this->getTaxManager()->getClosestTaxCategory($this->createVariant(), self::VAT)) {
            $this->createTaxRate(
                $this->getTaxCategory(),
                $this->getChannelsManager()->getDefaultChannel()->getDefaultTaxZone()
            );
        }
        //====================================================================//
        // Splash Finds the Tax Rate in Default Channel Zone
        $category = $this->getTaxManager()->getClosestTaxCategory($this->createVariant(), self::VAT);
        Assert::assertInstanceOf(TaxCategoryInterface::class, $category);
    }

    /**
     * The 20% VAT Rate is Available in All Channels Tax Zones
     *
     * Splash reads each channel price with the rate of its channel tax zone.
     *
     * @depends testDefaultVatRate
     */
    public function testChannelsVatRates(): void
    {
        $category = $this->getTaxManager()->getClosestTaxCategory($this->createVariant(), self::VAT);
        Assert::assertInstanceOf(TaxCategoryInterface::class, $category);
        $variant = $this->createVariant();
        $variant->setTaxCategory($category);
        foreach ($this->getChannelsManager()->getChannels() as $channel) {
            //====================================================================//
            // Ensure Test Tax Rate Exists in Channel Tax Zone
            $zone = $channel->getDefaultTaxZone();
            if ($zone && !$this->getTaxManager()->getChannelTaxRate($variant, $channel)) {
                $this->createTaxRate($category, $zone);
            }
            //====================================================================//
            // Splash Reads the Tax Rate in Channel Tax Zone
            $rate = $this->getTaxManager()->getChannelTaxRate($variant, $channel);
            Assert::assertNotNull($rate, sprintf("No VAT Rate for Channel %s", $channel->getCode()));
            Assert::assertEqualsWithDelta(self::VAT, $rate->getAmountAsPercentage(), 1E-3);
        }
    }

    /**
     * Create a New Variant (Not Persisted, No Tax Category)
     */
    private function createVariant(): ProductVariantInterface
    {
        $variant = $this->createNew("sylius.factory.product_variant");
        Assert::assertInstanceOf(ProductVariantInterface::class, $variant);

        return $variant;
    }

    /**
     * Get or Create Test Tax Category
     */
    private function getTaxCategory(): TaxCategoryInterface
    {
        $categories = $this->getSyliusService("sylius.repository.tax_category");
        Assert::assertInstanceOf(RepositoryInterface::class, $categories);
        $category = $categories->findOneBy(array("code" => self::CODE));
        if (!$category instanceof TaxCategoryInterface) {
            $category = $this->createNew("sylius.factory.tax_category");
            Assert::assertInstanceOf(TaxCategoryInterface::class, $category);
            $category->setCode(self::CODE);
            $category->setName("Splash VAT 20%");
            $this->getEntityManager()->persist($category);
        }

        return $category;
    }

    /**
     * Create Test Tax Rate for a Category in a Tax Zone
     */
    private function createTaxRate(TaxCategoryInterface $category, ?ZoneInterface $zone): void
    {
        Assert::assertNotNull($zone);
        $rate = $this->createNew("sylius.factory.tax_rate");
        Assert::assertInstanceOf(TaxRateInterface::class, $rate);
        $rate->setCode(sprintf("%s_%s", self::CODE, strtolower((string) $zone->getCode())));
        $rate->setName(sprintf("Splash VAT 20%% (%s)", $zone->getCode()));
        $rate->setAmount(self::VAT / 100);
        $rate->setIncludedInPrice(false);
        $rate->setCalculator("default");
        $rate->setCategory($category);
        $rate->setZone($zone);
        $this->getEntityManager()->persist($rate);
        $this->getEntityManager()->flush();
    }

    /**
     * Get Doctrine Entity Manager
     */
    private function getEntityManager(): EntityManagerInterface
    {
        $entityManager = $this->getSyliusService("doctrine.orm.entity_manager");
        Assert::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    /**
     * Create a New Sylius Resource from its Factory
     */
    private function createNew(string $factoryId): object
    {
        $factory = $this->getSyliusService($factoryId);
        Assert::assertInstanceOf(FactoryInterface::class, $factory);

        return $factory->createNew();
    }
}
