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

namespace Test\Splash\SyliusSplashPlugin\Core;

use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\Assert;
use Splash\Core\Dictionary\Objects\Order\Status;
use Splash\Core\Helpers\ObjectsHelper;
use Splash\SyliusSplashPlugin\Objects\Order;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderShippingStates;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Sylius Order Status: Written by Logistic in Simple Shipping Mode (Default Mode)
 *
 * The Splash validator only creates draft orders: status writing is tested here, on placed orders.
 */
class Unit10OrderStatusTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Logistic Cancels then Reopens a Placed Order Shipping
     */
    public function testWriteStatusOnPlacedOrder(): void
    {
        $order = $this->findOrder(array(
            "state" => OrderInterface::STATE_NEW,
            "shippingState" => OrderShippingStates::STATE_READY,
        ));
        $object = $this->getOrderObject();
        $objectId = (string) $order->getId();
        //====================================================================//
        // Cancel Shipping
        Assert::assertSame($objectId, $object->set($objectId, array("status" => Status::CANCELED)));
        Assert::assertSame(Status::CANCELED, $this->readStatus($objectId));
        //====================================================================//
        // Reopen Shipping
        Assert::assertSame($objectId, $object->set($objectId, array("status" => Status::PROCESSING)));
        Assert::assertNotSame(Status::CANCELED, $this->readStatus($objectId));
    }

    /**
     * Logistic Never Updates Draft Orders
     */
    public function testDraftOrderIsNotUpdated(): void
    {
        //====================================================================//
        // Create a Draft Order, as the Splash Validator does
        $customers = $this->getSyliusService("sylius.repository.customer");
        Assert::assertInstanceOf(ObjectRepository::class, $customers);
        $customer = $customers->findOneBy(array());
        Assert::assertInstanceOf(CustomerInterface::class, $customer);
        $objectId = $this->getOrderObject()->set(null, array(
            "customer" => ObjectsHelper::encode("ThirdParty", (string) $customer->getId()),
            "number" => uniqid("splash-draft-"),
        ));
        Assert::assertIsString($objectId);
        Assert::assertSame(Status::DRAFT, $this->readStatus($objectId));
        //====================================================================//
        // Status Write is Ignored
        $this->getOrderObject()->set($objectId, array("status" => Status::CANCELED));
        Assert::assertSame(Status::DRAFT, $this->readStatus($objectId));
    }

    /**
     * Find a Sylius Order
     *
     * @param array<string, string> $criteria
     */
    private function findOrder(array $criteria): OrderInterface
    {
        $repository = $this->getSyliusService("sylius.repository.order");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        $order = $repository->findOneBy($criteria);
        Assert::assertInstanceOf(OrderInterface::class, $order, (string) json_encode($criteria));

        return $order;
    }

    /**
     * Get Splash Order Object Service
     */
    private function getOrderObject(): Order
    {
        $object = $this->getSyliusService(Order::class);
        Assert::assertInstanceOf(Order::class, $object);

        return $object;
    }

    /**
     * Read Order Splash Status
     */
    private function readStatus(string $objectId): mixed
    {
        $data = $this->getOrderObject()->get($objectId, array("status"));
        Assert::assertIsArray($data);

        return $data["status"] ?? null;
    }
}
