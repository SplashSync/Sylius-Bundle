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

namespace Splash\SyliusSplashPlugin\Services\Customer;

use Doctrine\ORM\EntityManagerInterface;
use Splash\Core\Client\Splash;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\CustomerRepository;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Customer CRUD Manager
 * Manage Create / Load / Update / Delete for Customers
 */
class CrudManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly EntityManagerInterface $customerManager,
        private readonly CustomerRepository $customerRepository,
        private readonly FactoryInterface $customerFactory,
    ) {
    }

    /**
     * Load Customer by Id
     *
     * @param string $objectId Customer Id
     */
    public function load(string $objectId): ?CustomerInterface
    {
        $customer = $this->customerRepository->find($objectId);
        if (!$customer instanceof CustomerInterface) {
            Splash::log()->errTrace('Unable to load Customer '.$objectId);

            return null;
        }

        return $customer;
    }

    /**
     * Create a New Customer
     *
     * @param string $email Customer Email (Primary Key)
     */
    public function create(string $email): ?CustomerInterface
    {
        $customer = $this->customerFactory->createNew();
        if (!$customer instanceof CustomerInterface) {
            return Splash::log()->errNull('Unable to create a new Customer');
        }
        $customer->setEmail($email);
        $this->customerRepository->add($customer);

        return $customer;
    }

    /**
     * Save Customers Changes
     *
     * @param bool $needed Is This Update Needed
     */
    public function update(bool $needed): void
    {
        if ($needed) {
            $this->customerManager->flush();
        }
    }

    /**
     * Delete a Customer
     *
     * @param string $objectId Customer Id
     */
    public function delete(string $objectId): bool
    {
        $customer = $this->customerRepository->find($objectId);
        if ($customer instanceof CustomerInterface) {
            $this->customerRepository->remove($customer);
        }

        return true;
    }
}
