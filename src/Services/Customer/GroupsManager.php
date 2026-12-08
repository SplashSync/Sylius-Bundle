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

use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Component\Customer\Repository\CustomerGroupRepositoryInterface;

/**
 * Customer Groups Manager
 *
 * Groups are never created on the fly: values are resolved against existing
 * groups only, by code first, then by name (case insensitive).
 */
class GroupsManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly CustomerGroupRepositoryInterface $customerGroupRepository,
    ) {
    }

    /**
     * Get Available Customer Groups as Field Choices
     *
     * @return array<string, string>
     */
    public function getChoices(): array
    {
        $choices = array();
        foreach ($this->getGroups() as $group) {
            if ($group->getCode()) {
                $choices[(string) $group->getCode()] = (string) $group->getName();
            }
        }

        return $choices;
    }

    /**
     * Find the First Existing Customer Group of a List: by Code, then by Name
     *
     * @param array $values Groups Codes or Names
     */
    public function findFirst(array $values): ?CustomerGroupInterface
    {
        $groups = $this->getGroups();
        foreach ($values as $value) {
            $value = trim(is_scalar($value) ? (string) $value : "");
            if ("" === $value) {
                continue;
            }
            //====================================================================//
            // Search by Code
            foreach ($groups as $group) {
                if ($value === (string) $group->getCode()) {
                    return $group;
                }
            }
            //====================================================================//
            // Search by Name (case insensitive)
            foreach ($groups as $group) {
                if (0 === strcasecmp($value, (string) $group->getName())) {
                    return $group;
                }
            }
        }

        return null;
    }

    /**
     * Get All Customer Groups
     *
     * @return CustomerGroupInterface[]
     */
    private function getGroups(): array
    {
        return $this->customerGroupRepository->findAll();
    }
}
