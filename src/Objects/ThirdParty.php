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
use Splash\Core\Interfaces\Object\PrimaryKeysAwareInterface;
use Splash\Core\Models\Objects\GenericFieldsTrait;
use Splash\Core\Models\Objects\IntelParserTrait;
use Splash\Core\Models\Objects\SimpleFieldsTrait;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\CustomerRepository;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Customer\Repository\CustomerGroupRepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sylius Customer Object
 *
 * @property CustomerRepository $repository
 */
#[AsStandaloneObject("ThirdParty")]
class ThirdParty extends AbstractStandaloneObject implements PrimaryKeysAwareInterface
{
    // Splash Php Core Traits
    use IntelParserTrait;
    use SimpleFieldsTrait;
    use GenericFieldsTrait;

    // ThirdParty Traits
    use ThirdParty\CrudTrait;
    use ThirdParty\PrimaryTrait;
    use ThirdParty\ObjectsListTrait;
    use ThirdParty\CoreTrait;
    use ThirdParty\MainTrait;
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
     * @var TranslatorInterface
     */
    protected TranslatorInterface $translator;

    /**
     * Sylius Customers Factory
     */
    protected FactoryInterface $factory;

    /**
     * Sylius Customer Groups Repository
     *
     * @var CustomerGroupRepositoryInterface
     */
    protected CustomerGroupRepositoryInterface $groups;

    //====================================================================//
    // Service Constructor
    //====================================================================//

    /**
     * Service Constructor
     */
    public function __construct(
        TranslatorInterface $translator,
        EntityManagerInterface $customerManager,
        CustomerRepository $customerRepository,
        FactoryInterface $customerFactory,
        CustomerGroupRepositoryInterface $customerGroupRepository
    ) {
        //====================================================================//
        // Link to Symfony Translator
        $this->translator = $translator;
        //====================================================================//
        // Link to Doctrine Entity Manager Services
        $this->entityManager = $customerManager;
        //====================================================================//
        // Link to Customers Repository
        $this->repository = $customerRepository;
        //====================================================================//
        // Link to Customers Factory
        $this->factory = $customerFactory;
        //====================================================================//
        // Link to Customer Groups Repository
        $this->groups = $customerGroupRepository;
    }
}
