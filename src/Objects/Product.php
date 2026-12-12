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
use Splash\Core\Interfaces\Object\PrimaryKeysAwareInterface;
use Splash\Core\Models\Objects\GenericFieldsTrait;
use Splash\Core\Models\Objects\IntelParserTrait;
use Splash\Core\Models\Objects\SimpleFieldsTrait;
use Splash\Scopes\Product\CategoriesReceiver;
use Splash\Scopes\Product\GalleryReceiver;
use Splash\Scopes\Product\VariantsReceiver;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\ProductVariantRepository as Variants;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;

/**
 * Sylius Product Object
 */
#[AsStandaloneObject(
    type: "Product",
    scopes: array(
        VariantsReceiver::class,
        GalleryReceiver::class,
        CategoriesReceiver::class
    )
)]
class Product extends AbstractStandaloneObject implements PrimaryKeysAwareInterface
{
    // Splash Php Core Traits
    use IntelParserTrait;
    use SimpleFieldsTrait;
    use GenericFieldsTrait;

    // Common Traits
    use Common\TimestampTrait;

    // Product Traits
    use Product\CrudTrait;
    use Product\PrimaryTrait;
    use Product\ObjectsListTrait;
    use Product\CoreTrait;
    use Product\ShippingTrait;
    use Product\DescriptionsTrait;
    use Product\PricingTrait;
    use Product\TaxesTrait;
    use Product\StocksTrait;
    use Product\CoverImageTrait;
    use Product\ImagesTrait;
    use Product\CategoriesTrait;
    use Product\AttributesTrait;

    // Products Variants Traits
    use Product\Variants\CoreTrait;
    use Product\Variants\AttributesTrait;

    //====================================================================//
    // Object Definition Parameters
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static string $name = "Product";

    /**
     * {@inheritdoc}
     */
    protected static string $description = 'Sylius Product Object';

    /**
     * {@inheritdoc}
     */
    protected static string $ico = 'fa fa-product-hunt';

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushCreated = false;

    //====================================================================//
    // Private variables
    //====================================================================//

    /**
     * @phpstan-var ProductVariantInterface
     */
    protected object $object;

    /**
     * @var ProductInterface
     */
    protected $product;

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
    public function __construct(Variants $productVariantRepository, SyliusSplashLocator $locator)
    {
        //====================================================================//
        // Link to Product Variants Repository
        $this->repository = $productVariantRepository;
        //====================================================================//
        // Link to Splash Sylius Services Locator
        $this->locator = $locator;
    }
}
