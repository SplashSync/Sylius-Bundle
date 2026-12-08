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

use Sylius\Component\Core\Model\CustomerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Customer Genders Manager
 */
class GendersManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Get Translated Name of a Sylius Customer Gender
     *
     * @param null|string $gender Sylius Gender Code
     */
    public function getName(?string $gender): string
    {
        return match ($gender) {
            CustomerInterface::MALE_GENDER => $this->translator->trans("sylius.gender.male", array(), "messages"),
            CustomerInterface::FEMALE_GENDER => $this->translator->trans("sylius.gender.female", array(), "messages"),
            default => $this->translator->trans("sylius.gender.unknown", array(), "messages"),
        };
    }
}
