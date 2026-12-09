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
use Splash\Scopes\ThirdParty\Provider as ThirdPartyProvider;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\CustomerRepository;
use Sylius\Component\Core\Model\CustomerInterface;

/**
 * Sylius Customer Object
 */
#[AsStandaloneObject(
    type: "ThirdParty",
    scopes: array(
        ThirdPartyProvider::class
    )
)]
class ThirdParty extends AbstractStandaloneObject implements PrimaryKeysAwareInterface
{
    // Splash Php Core Traits
    use IntelParserTrait;
    use SimpleFieldsTrait;
    use GenericFieldsTrait;

    // Common Traits
    use Common\TimestampTrait;

    // ThirdParty Traits
    use ThirdParty\CrudTrait;
    use ThirdParty\PrimaryTrait;
    use ThirdParty\ObjectsListTrait;
    use ThirdParty\CoreTrait;
    use ThirdParty\MainTrait;
    use ThirdParty\CivilityTrait;
    use ThirdParty\GroupTrait;

    //====================================================================//
    // Object Definition Parameters
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static string $name = "Customer";

    /**
     * {@inheritdoc}
     */
    protected static string $description = 'Sylius Customer Object';

    /**
     * {@inheritdoc}
     */
    protected static string $ico = 'fa fa-user';

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushCreated = false;

    //====================================================================//
    // Private variables
    //====================================================================//

    /**
     * @phpstan-var CustomerInterface
     */
    protected object $object;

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
    public function __construct(CustomerRepository $customerRepository, SyliusSplashLocator $locator)
    {
        //====================================================================//
        // Link to Customers Repository
        $this->repository = $customerRepository;
        //====================================================================//
        // Link to Splash Sylius Services Locator
        $this->locator = $locator;
    }
}
