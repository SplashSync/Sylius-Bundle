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

use Doctrine\ORM\EntityManagerInterface as Manager;
use Splash\Bundle\Models\AbstractStandaloneObject;
use Splash\Core\Client\Splash;
use Splash\Core\Interfaces\Object\PrimaryKeysAwareInterface;
use Splash\Core\Models\Objects\GenericFieldsTrait;
use Splash\Core\Models\Objects\IntelParserTrait;
use Splash\Core\Models\Objects\SimpleFieldsTrait;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\OrderRepository as Orders;
use Sylius\Component\Core\Model\OrderInterface;

/**
 * Sylius Orders & Invoices Objects Base
 *
 * @property Orders $repository
 */
abstract class AbstractOrder extends AbstractStandaloneObject implements PrimaryKeysAwareInterface
{
    // Splash Php Core Traits
    use IntelParserTrait;
    use SimpleFieldsTrait;
    use GenericFieldsTrait;

    // Common Traits
    use Common\TimestampTrait;
    use Common\ChannelTrait;

    // Order Traits
    use Order\CrudTrait;
    use Order\PrimaryTrait;
    use Order\CoreTrait;
    use Order\StatusMetaTrait;
    use Order\ItemsTrait;
    use Order\PaymentsTrait;
    use Order\StatusOrderTrait;
    use Order\StatusShippingTrait;
    use Order\DeliveryTrait;
    use Order\TotalsTrait;
    use Order\ShipmentTrait;
    use Order\ShipmentsTrait;
    use Order\ObjectsListTrait;

    //====================================================================//
    // Object Definition Parameters
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    protected static string $name = "Order";

    /**
     * {@inheritdoc}
     */
    protected static string $description = 'Sylius Order Object';

    /**
     * {@inheritdoc}
     */
    protected static string $ico = 'fa fa-shopping-cart';

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushCreated = false;

    /**
     * {@inheritdoc}
     */
    protected static bool $enablePushDeleted = false;

    //====================================================================//
    // Private variables
    //====================================================================//

    /**
     * @phpstan-var OrderInterface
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
    public function __construct(
        Orders $orderRepository,
        Manager $orderManager,
        SyliusSplashLocator $locator
    ) {
        //====================================================================//
        // Link to Orders Repository
        $this->repository = $orderRepository;
        //====================================================================//
        // Link to Doctrine Entity Manager Services
        $this->entityManager = $orderManager;
        //====================================================================//
        // Link to Splash Sylius Services Locator
        $this->locator = $locator;
    }

    /**
     * Check if Logistic Mode is Enabled (Never for Invoices)
     */
    protected function isLogisticMode(): bool
    {
        return !($this instanceof Invoice)
            && $this->locator->getConfiguration()->isLogisticMode()
        ;
    }

    /**
     * Check if Simple Shipping Mode is Enabled: Logistic without Multi-Shipments (Never for Invoices)
     */
    protected function isSimpleShippingMode(): bool
    {
        return !($this instanceof Invoice)
            && $this->locator->getConfiguration()->isSimpleShippingMode()
        ;
    }
}
