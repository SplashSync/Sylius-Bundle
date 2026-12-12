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

namespace Splash\SyliusSplashPlugin\Objects;

use Splash\Bundle\Attributes\AsStandaloneObject;
use Splash\Bundle\Models\AbstractStandaloneObject;
use Splash\Core\Models\Objects\GenericFieldsTrait;
use Splash\Core\Models\Objects\IntelParserTrait;
use Splash\Core\Models\Objects\SimpleFieldsTrait;
use Splash\Scopes\Category\Receiver as CategoryReceiver;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;
use Sylius\Bundle\TaxonomyBundle\Doctrine\ORM\TaxonRepository;
use Sylius\Component\Core\Model\TaxonInterface;

/**
 * Sylius Taxon Object: Products Categories
 */
#[AsStandaloneObject(
    type: "Category",
    scopes: array(
        CategoryReceiver::class
    )
)]
class Category extends AbstractStandaloneObject
{
    // Splash Php Core Traits
    use IntelParserTrait;
    use SimpleFieldsTrait;
    use GenericFieldsTrait;

    // Common Traits
    use Common\TimestampTrait;

    // Category Traits
    use Category\CrudTrait;
    use Category\ObjectsListTrait;
    use Category\CoreTrait;
    use Category\DescriptionsTrait;
    use Category\ImageTrait;

    //====================================================================//
    // Object Definition Parameters
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static string $name = "Category";

    /**
     * {@inheritdoc}
     */
    protected static string $description = 'Sylius Taxon Object: Products Categories';

    /**
     * {@inheritdoc}
     */
    protected static string $ico = 'fa fa-folder-open';

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushCreated = false;

    //====================================================================//
    // Private variables
    //====================================================================//

    /**
     * @phpstan-var TaxonInterface
     */
    protected object $object;

    /**
     * Sylius Taxons Repository
     */
    protected TaxonRepository $repository;

    /**
     * Splash Sylius Services Locator
     */
    protected SyliusSplashLocator $locator;

    //====================================================================//
    // Service Constructor
    //====================================================================//

    /**
     * Service Constructor
     */
    public function __construct(TaxonRepository $taxonRepository, SyliusSplashLocator $locator)
    {
        //====================================================================//
        // Link to Taxons Repository
        $this->repository = $taxonRepository;
        //====================================================================//
        // Link to Splash Sylius Services Locator
        $this->locator = $locator;
    }
}
