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

namespace Splash\SyliusSplashPlugin\Objects\Address;

use Splash\Core\Client\Splash;
use Splash\Core\Helpers\ObjectsHelper;
use Sylius\Component\Core\Model\AddressInterface;

/**
 * Sylius Address CRUD
 */
trait CrudTrait
{
    use \Splash\SyliusSplashPlugin\Helpers\Doctrine\CrudTrait;

    /**
     * @var string[]
     */
    private static array $requiredFields = array(
        "firstname",
        "lastname",
        "street",
        "city",
        "postcode",
        "countrycode",
    );

    /**
     * Create Request Object
     *
     * @return null|AddressInterface
     */
    public function create(): ?AddressInterface
    {
        //====================================================================//
        // Stack Trace
        Splash::log()->trace();

        //====================================================================//
        // Check Customer Id is given
        if (empty($this->in["customer"]) || !is_string($this->in["customer"])) {
            return Splash::log()->errNull(
                "ErrLocalFieldMissing",
                __CLASS__,
                __FUNCTION__,
                "customer"
            );
        }
        //====================================================================//
        // Load Customer
        $customer = $this->customers->find((int) ObjectsHelper::id($this->in["customer"]));
        if (empty($customer)) {
            return Splash::log()->errNull("Address : Unable Load Parent Customer");
        }
        //====================================================================//
        // Create New Entity
        /** @var AddressInterface $address */
        $address = $this->factory->createNew();
        $this->object = $address;
        //====================================================================//
        // Setup required Fields
        foreach (self::$requiredFields as $fieldName) {
            //====================================================================//
            // Check Field is Not Empty
            if (empty($this->in[$fieldName])) {
                return Splash::log()->errNull(
                    "ErrLocalFieldMissing",
                    __CLASS__,
                    __FUNCTION__,
                    $fieldName
                );
            }
            //====================================================================//
            // Pre-Setup Field Field is Not Empty
            $this->setGeneric($fieldName, $this->in[$fieldName]);
        }
        //====================================================================//
        // Persist New Entity
        $this->repository->add($address);

        return $address;
    }
}
