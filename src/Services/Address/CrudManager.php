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

namespace Splash\SyliusSplashPlugin\Services\Address;

use Splash\Core\Client\Splash;
use Sylius\Bundle\CoreBundle\Doctrine\ORM\AddressRepository;
use Sylius\Component\Core\Model\AddressInterface;

/**
 * Address CRUD Manager
 * Manage Addresses Loading for Splash Objects (Orders)
 */
class CrudManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly AddressRepository $addressRepository,
    ) {
    }

    /**
     * Load Address by Id
     *
     * @param string $objectId Address Id
     */
    public function load(string $objectId): ?AddressInterface
    {
        $address = $this->addressRepository->find($objectId);
        if (!$address instanceof AddressInterface) {
            Splash::log()->errTrace('Unable to load Address '.$objectId);

            return null;
        }

        return $address;
    }
}
