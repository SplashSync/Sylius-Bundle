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
use Splash\Capabilities\Reference\PaymentMethods as PaymentMethodsCapability;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;

/**
 * Sylius Payment Methods Resource
 *
 * Enabled Sylius payment methods, with the Splash payment method each one
 * is exchanged as (see bundle configuration: payment_methods & payment_gateways).
 */
#[AsStandaloneAiTool]
class PaymentMethods extends AbstractStandaloneAiTool implements CapabilityAwareInterface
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
        return PaymentMethodsCapability::class;
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        $manager = $this->locator->getPaymentsManager();
        $items = array();
        foreach ($manager->getEnabledMethods() as $method) {
            $splashCode = $manager->toSplashMethod($method);
            $items[] = array_filter(
                array(
                    "code" => (string) $method->getCode(),
                    "name" => (string) ($method->getName() ?: $method->getCode()),
                    "method" => $splashCode,
                    "provider" => $manager->getMethodProvider($method),
                    "instant" => $splashCode ? $manager->isInstant($splashCode) : null,
                    "description" => trim(strip_tags((string) $method->getDescription())) ?: null,
                ),
                static fn ($value): bool => null !== $value
            );
        }

        return $items;
    }
}
