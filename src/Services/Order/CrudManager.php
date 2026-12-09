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

namespace Splash\SyliusSplashPlugin\Services\Order;

use Exception;
use Splash\Core\Client\Splash;
use Splash\SyliusSplashPlugin\Services\System\ChannelsManager;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\OrderRepository;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Orders CRUD Manager
 * Manage Orders Creation, in Splash Default Channel
 */
class CrudManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly FactoryInterface $orderFactory,
        private readonly ChannelsManager $channelsManager,
    ) {
    }

    /**
     * Find an Order by Number (Reference Shown to the Customer)
     */
    public function findByNumber(string $number): ?OrderInterface
    {
        $order = $this->orderRepository->findOneBy(array("number" => $number));

        return ($order instanceof OrderInterface) ? $order : null;
    }

    /**
     * Create a New Order, in Default Channel, Locale & Currency
     *
     * @throws Exception
     */
    public function create(): ?OrderInterface
    {
        //====================================================================//
        // Load Default Channel
        $dfChannel = $this->channelsManager->getDefaultChannel();
        //====================================================================//
        // Create a New Object
        $order = $this->orderFactory->createNew();
        if (!$order instanceof OrderInterface) {
            return Splash::log()->errNull('Unable to create a new Order');
        }
        $order->setChannel($dfChannel);
        if ($dfLocale = $dfChannel->getDefaultLocale()) {
            $order->setLocaleCode($dfLocale->getCode());
        }
        if ($dfCurrency = $dfChannel->getBaseCurrency()) {
            $order->setCurrencyCode($dfCurrency->getCode());
        }
        //====================================================================//
        // Persist New Object
        $this->orderRepository->add($order);

        return $order;
    }
}
