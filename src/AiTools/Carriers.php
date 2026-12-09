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

namespace Splash\SyliusSplashPlugin\AiTools;

use Splash\Bundle\Attributes\AsStandaloneAiTool;
use Splash\Bundle\Models\AbstractStandaloneAiTool;
use Splash\Capabilities\Reference\Carriers as CarriersCapability;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;

/**
 * Sylius Carriers Resource: Enabled Shipping Methods
 *
 * Code is the value orders carry as shipping method. Description gives the Sylius
 * description and the shipping zone of the method.
 */
#[AsStandaloneAiTool]
class Carriers extends AbstractStandaloneAiTool implements CapabilityAwareInterface
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly SyliusSplashLocator $locator,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCapability(): string
    {
        return CarriersCapability::class;
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        $items = array();
        foreach ($this->locator->getCarriersManager()->getEnabledMethods() as $method) {
            $details = array_filter(array(
                trim(strip_tags((string) $method->getDescription())),
                ($zone = $method->getZone()?->getName()) ? sprintf("Zone: %s", $zone) : null,
            ));
            $items[] = array_filter(
                array(
                    "code" => (string) $method->getCode(),
                    "name" => (string) ($method->getName() ?: $method->getCode()),
                    "description" => implode(". ", $details) ?: null,
                ),
                static fn ($value): bool => null !== $value
            );
        }

        return $items;
    }
}
