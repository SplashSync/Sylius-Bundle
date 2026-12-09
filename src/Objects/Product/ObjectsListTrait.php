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

use Doctrine\ORM\QueryBuilder;
use Sylius\Component\Core\Model\ProductVariantInterface;

/**
 * Sylius Product Objects Lists
 */
trait ObjectsListTrait
{
    use \Splash\Bundle\Helpers\Doctrine\ObjectsListHelperTrait;

    /**
     * Filter Products List by SKU: Variant Code
     *
     * Variants with a code containing the filter.
     */
    protected function setObjectListFilter(QueryBuilder $queryBuilder, string $filter): void
    {
        $queryBuilder->andWhere($queryBuilder->expr()->like('c.code', ":textFilter"));
        $queryBuilder->setParameter('textFilter', "%".$filter."%");
    }

    /**
     * Transform Product To List Array Data
     *
     * @param ProductVariantInterface $variant
     *
     * @return array
     */
    protected function getObjectListArray(ProductVariantInterface $variant): array
    {
        $product = $variant->getProduct();

        return array(
            'id' => $variant->getId(),
            'code' => $variant->getCode(),
            'enabled' => $product ? $product->isEnabled() : false,
            'onHand' => $variant->getOnHand(),
        );
    }
}
