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

use Doctrine\ORM\EntityRepository;
use Sylius\Component\Addressing\Model\ProvinceInterface;

/**
 * Sylius Provinces Manager
 *
 * Sylius addresses store either a province code (province selected among
 * the provinces of the country) or a free province name: never both.
 */
class ProvincesManager
{
    /**
     * Provinces Names Cache, by Province Code
     *
     * @var array<string, null|string>
     */
    private array $names = array();

    /**
     * Service Constructor
     */
    public function __construct(
        private readonly EntityRepository $provinceRepository,
    ) {
    }

    /**
     * Get Province Name from its Code
     *
     * @param null|string $provinceCode Sylius Province Code (i.e. US-CA)
     */
    public function getName(?string $provinceCode): ?string
    {
        if (empty($provinceCode)) {
            return null;
        }
        if (!array_key_exists($provinceCode, $this->names)) {
            $province = $this->provinceRepository->findOneBy(array("code" => $provinceCode));
            $this->names[$provinceCode] = ($province instanceof ProvinceInterface)
                ? $province->getName()
                : null
            ;
        }

        return $this->names[$provinceCode];
    }
}
