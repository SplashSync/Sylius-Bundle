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

namespace Splash\SyliusSplashPlugin\AiTools;

use Splash\Bundle\Attributes\AsStandaloneAiTool;
use Splash\Bundle\Models\AbstractStandaloneAiTool;
use Splash\Capabilities\Product\CheckStock as CheckStockCapability;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;

/**
 * Sylius Stock Check: Stock of Product Variants, by SKU (Variant Code)
 *
 * Sylius has a single stock per variant, without locations:
 * - physical: on hand quantity
 * - stock:    available quantity, on hand minus on hold (reserved by placed orders)
 */
#[AsStandaloneAiTool]
class CheckStock extends AbstractStandaloneAiTool implements CapabilityAwareInterface
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly SyliusSplashLocator $locator,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCapability(): string
    {
        return CheckStockCapability::class;
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        $manager = $this->locator->getProductCrudManager();
        $items = array();
        foreach (array_slice((array) ($inputs["skus"] ?? array()), 0, 20) as $sku) {
            $variant = is_scalar($sku) ? $manager->findVariantBySku((string) $sku) : null;
            if (!$variant) {
                continue;
            }
            $onHand = (int) $variant->getOnHand();
            $items[] = array(
                "sku" => (string) $variant->getCode(),
                "stock" => max(0, $onHand - (int) $variant->getOnHold()),
                "physical" => $onHand,
            );
        }

        return $items;
    }
}
