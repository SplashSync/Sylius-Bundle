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

use Doctrine\ORM\EntityManagerInterface;
use Splash\Bundle\Attributes\AsStandaloneObject;
use Splash\Bundle\Models\AbstractStandaloneObject;
use Splash\Core\Models\Objects\GenericFieldsTrait;
use Splash\Core\Models\Objects\IntelParserTrait;
use Splash\Core\Models\Objects\SimpleFieldsTrait;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\AddressRepository;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\CustomerRepository;
use Sylius\Component\Core\Model\AddressInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Sylius Address Object
 */
#[AsStandaloneObject("Address")]
class Address extends AbstractStandaloneObject
{
    // Splash Php Core Traits
    use IntelParserTrait;
    use SimpleFieldsTrait;
    use GenericFieldsTrait;

    // Common Traits
    use Common\TimestampTrait;

    // Sylius Address Traits
    use Address\CrudTrait;
    use Address\ObjectsListTrait;
    use Address\CoreTrait;
    use Address\PostalTrait;

    //====================================================================//
    // Object Definition Parameters
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static string $name = "Address";

    /**
     * {@inheritdoc}
     */
    protected static string $description = 'Sylius Address Object';

    /**
     * {@inheritdoc}
     */
    protected static string $ico = 'fa fa-envelope';

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushCreated = false;

    //====================================================================//
    // Private variables
    //====================================================================//

    /**
     * @phpstan-var AddressInterface
     */
    protected object $object;

    /**
     * @var CustomerRepository
     */
    protected CustomerRepository $customers;

    /**
     * Sylius Addresses Factory
     */
    protected FactoryInterface $factory;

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
    public function __construct(
        EntityManagerInterface $addressManager,
        AddressRepository $addressRepository,
        FactoryInterface $addressFactory,
        CustomerRepository $customerRepository,
        SyliusSplashLocator $locator
    ) {
        //====================================================================//
        // Link to Doctrine Entity Manager Services
        $this->entityManager = $addressManager;
        //====================================================================//
        // Link to Address Repository
        $this->repository = $addressRepository;
        //====================================================================//
        // Link to Address Factory
        $this->factory = $addressFactory;
        //====================================================================//
        // Link to Customer Repository
        $this->customers = $customerRepository;
        //====================================================================//
        // Link to Splash Sylius Services Locator
        $this->locator = $locator;
    }
}
