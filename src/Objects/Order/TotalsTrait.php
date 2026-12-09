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

namespace Splash\SyliusSplashPlugin\Objects\Order;

use Splash\Core\Helpers\PricesHelper;
use Splash\Templates\Accounting\AccountingCoreFields;
use Splash\Templates\Accounting\AccountingTotalsFields;

/**
 * Sylius Customer Order Totals Field
 */
trait TotalsTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildTotalsFields(): void
    {
        $totals = array(
            "price_total" => AccountingTotalsFields::TOTAL,
            "price_products" => AccountingTotalsFields::TOTAL_PRODUCTS,
            "price_shipping" => AccountingTotalsFields::TOTAL_SHIPPING,
            "price_discount" => AccountingTotalsFields::TOTAL_DISCOUNT,
            "currencyCode" => AccountingCoreFields::CURRENCY,
        );
        foreach ($totals as $fieldId => $template) {
            $this->fieldsFactory()
                ->createFromTemplate($fieldId, $template)
                ->group("Totals")
                ->isReadOnly()
            ;
        }
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    private function getTotalsFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // READ Fields
        switch ($fieldName) {
            case 'price_total':
                $orderTotal = $this->object->getTotal();
                $this->out[$fieldName] = PricesHelper::encode(
                    null,
                    self::toVatPercents($orderTotal - $this->object->getTaxTotal(), $orderTotal),
                    (double) ($orderTotal / 100),
                    $this->object->getCurrencyCode() ?? "USD",
                );

                break;
            case 'price_products':
                $itemsTotal = $this->object->getItemsTotal();
                $this->out[$fieldName] = PricesHelper::encode(
                    null,
                    self::toVatPercents($itemsTotal - $this->getItemsTaxTotal(), $itemsTotal),
                    (double) ($itemsTotal / 100),
                    $this->object->getCurrencyCode() ?? "USD",
                );

                break;
            case 'price_shipping':
                $this->out[$fieldName] = PricesHelper::encode(
                    (double) ($this->object->getShippingTotal() / 100),
                    0.0,
                    null,
                    $this->object->getCurrencyCode() ?? "USD",
                );

                break;
            case 'price_discount':
                $this->out[$fieldName] = PricesHelper::encode(
                    (double) abs($this->object->getOrderPromotionTotal() / 100),
                    0.0,
                    null,
                    $this->object->getCurrencyCode() ?? "USD",
                );

                break;
            case 'currencyCode':
                $this->getGeneric($fieldName);

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }

    /**
     * Get Taxes Total of Order Items, Shipping Taxes Excluded
     */
    private function getItemsTaxTotal(): int
    {
        $taxTotal = 0;
        foreach ($this->object->getItems() as $item) {
            $taxTotal += $item->getTaxTotal();
        }

        return $taxTotal;
    }

    /**
     * Compute Vat Percentile from Both Price Values
     *
     * @param float $priceTaxExcl
     * @param float $priceTaxIncl
     *
     * @return float
     */
    private static function toVatPercents(float $priceTaxExcl, float $priceTaxIncl): float
    {
        return (($priceTaxExcl > 0) && ($priceTaxIncl > 0) && ($priceTaxExcl <= $priceTaxIncl))
            ? 100 * ($priceTaxIncl - $priceTaxExcl) / $priceTaxExcl
            : 0.0
        ;
    }
}
