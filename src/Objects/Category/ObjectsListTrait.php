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

namespace Splash\SyliusSplashPlugin\Objects\Category;

use Doctrine\ORM\QueryBuilder;
use Sylius\Component\Core\Model\TaxonInterface;

/**
 * Sylius Taxons Objects List
 */
trait ObjectsListTrait
{
    use \Splash\Bundle\Helpers\Doctrine\ObjectsListHelperTrait;

    /**
     * Filter Categories List by Code
     *
     * Taxons with a code containing the filter.
     */
    protected function setObjectListFilter(QueryBuilder $queryBuilder, string $filter): void
    {
        $queryBuilder->andWhere($queryBuilder->expr()->like('c.code', ":textFilter"));
        $queryBuilder->setParameter('textFilter', "%".$filter."%");
    }

    /**
     * Transform Taxon To List Array Data
     *
     * @param TaxonInterface $taxon
     *
     * @return array
     */
    protected function getObjectListArray(TaxonInterface $taxon): array
    {
        return array(
            'id' => $taxon->getId(),
            'code' => $taxon->getCode(),
            'name' => $this->locator->getCategoryTranslationsManager()->getDefaultName($taxon),
            'enabled' => $taxon->isEnabled(),
        );
    }
}
