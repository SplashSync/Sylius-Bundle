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

namespace Splash\SyliusSplashPlugin\Objects\Product;

use Splash\Core\Dictionary\SplFields;
use Splash\Templates\ProductFields;

/**
 * Sylius Product Prices Fields
 */
trait PricingTrait
{
    /**
     * Build Fields using FieldFactory
     */
    protected function buildPricesFields(): void
    {
        $channels = $this->locator->getChannelsManager();
        //====================================================================//
        // Walk on All Available Channels
        foreach ($channels->getChannels() as $channel) {
            //====================================================================//
            // Generate Identifier Suffix (None for Default Channel)
            $suffix = $channels->getChannelSuffix($channel);
            $currency = (string) $channel->getBaseCurrency()?->getCode();
            //====================================================================//
            // Product Selling Price: Standard Template on Default Channel
            if (empty($suffix)) {
                $this->fieldsFactory()
                    ->createFromTemplate("price", ProductFields::PRICE)
                    ->isListed(false)
                ;
            } else {
                $this->fieldsFactory()->create(SplFields::PRICE)
                    ->identifier("price".$suffix)
                    ->name("Price (".$channel->getCode().")")
                    ->description("Selling Price (".$channel->getName().")")
                    ->microData("http://schema.org/Product", "price".$suffix)
                    ->group("Pricing")
                ;
            }
            $this->fieldsFactory()->addOption("Currency", $currency);
            //====================================================================//
            // Original Price: Sylius Strikethrough Price, No Standard Template
            $this->fieldsFactory()->create(SplFields::PRICE)
                ->identifier("originalPrice".$suffix)
                ->name("Original Price (".$channel->getCode().")")
                ->description("Original Price, before Catalog Promotions (".$channel->getName().")")
                ->group("Pricing")
                ->addOption("Currency", $currency)
            ;
        }
    }

    /**
     * Read requested Field
     *
     * @param null|string $key       Input List Key
     * @param string      $fieldName Field Identifier / Name
     */
    protected function getPricesFields(?string $key, string $fieldName): void
    {
        //====================================================================//
        // reduce Load By Checking Field Name
        if (false === strpos(strtolower($fieldName), "price")) {
            return;
        }
        //====================================================================//
        // Walk on All Available Channels
        foreach ($this->locator->getChannelsManager()->getChannels() as $channel) {
            //====================================================================//
            // Generate Identifier Suffix
            $suffix = $this->locator->getChannelsManager()->getChannelSuffix($channel);
            //====================================================================//
            // READ Fields
            $original = match ($fieldName) {
                'price'.$suffix => false,
                'originalPrice'.$suffix => true,
                default => null,
            };
            if (null === $original) {
                continue;
            }
            //====================================================================//
            // Read Price or Original Price
            $this->out[$fieldName] = $this->locator->getProductPricingManager()
                ->getChannelPrice($this->object, $channel, $original)
            ;
            unset($this->in[$key]);
        }
    }

    /**
     * Write Given Fields
     *
     * @param string     $fieldName Field Identifier / Name
     * @param null|array $fieldData Field Data
     */
    protected function setPricesFields(string $fieldName, ?array $fieldData): void
    {
        //====================================================================//
        // reduce Load By Checking Field Name
        if (false === strpos(strtolower($fieldName), "price")) {
            return;
        }
        //====================================================================//
        // Walk on All Available Channels
        foreach ($this->locator->getChannelsManager()->getChannels() as $channel) {
            //====================================================================//
            // Generate Identifier Suffix
            $suffix = $this->locator->getChannelsManager()->getChannelSuffix($channel);
            //====================================================================//
            // READ Fields
            switch ($fieldName) {
                //====================================================================//
                // PRICE INFORMATIONS
                //====================================================================//

                case 'price'.$suffix:
                    //====================================================================//
                    // Write Price
                    $updated = $this->locator->getProductPricingManager()
                        ->setChannelPrice($this->object, $channel, false, $fieldData)
                    ;
                    unset($this->in[$fieldName]);
                    if ($updated) {
                        $this->needUpdate('product');
                    }

                    break;
                case 'originalPrice'.$suffix:
                    //====================================================================//
                    // Write Original Price
                    $updated = $this->locator->getProductPricingManager()
                        ->setChannelPrice($this->object, $channel, true, $fieldData)
                    ;
                    unset($this->in[$fieldName]);
                    if ($updated) {
                        $this->needUpdate('product');
                    }

                    break;
            }
        }
    }
}
