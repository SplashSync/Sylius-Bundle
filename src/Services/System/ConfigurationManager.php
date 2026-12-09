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

namespace Splash\SyliusSplashPlugin\Services\System;

use Splash\SyliusSplashPlugin\Dictionary\SyliusPaymentMethods;
use Splash\SyliusSplashPlugin\Models\Configuration\LogisticConfigurationTrait;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Webmozart\Assert\Assert;

/**
 * Splash Sylius Bundle Configuration
 *
 * Single access point to the bundle configuration: receives the processed
 * configuration (defaults are set by the bundle configuration tree) and the
 * Sylius parameters it depends on, and exposes them as typed getters.
 */
#[Autoconfigure(bind: array(
    '$configuration' => "%splash_sylius%",
    '$locale' => "%locale%",
    '$publicDir' => "%sylius_core.public_dir%",
))]
class ConfigurationManager
{
    use LogisticConfigurationTrait;

    /**
     * Default Channel Code: use the First Sylius Channel
     */
    public const AUTO_CHANNEL = "default";

    /**
     * Relative Path of Sylius Images Storage, from Public Directory
     */
    public const IMAGES_PATH = "/media/image/";

    /**
     * Code of Sylius Default Channel for Splash
     */
    private string $defaultChannel;

    /**
     * Invoices Feature: Expose Sylius Orders as Splash Invoices
     */
    private bool $invoices;

    /**
     * Shop Default Locale Code
     */
    private string $locale;

    /**
     * Absolute Path of Sylius Images Storage
     */
    private string $imagesFolder;

    /**
     * Default Weights Unit
     */
    private string $weightsUnit;

    /**
     * Default Dimensions Unit
     */
    private string $dimensionsUnit;

    /**
     * Payment Methods Mapping: Sylius Code => Splash Payment Method Code
     *
     * @var array<string, string>
     */
    private array $paymentMethods;

    /**
     * Payment Gateways Mapping: Sylius Gateway Factory => Splash Payment Method Code
     *
     * @var array<string, string>
     */
    private array $paymentGateways;

    /**
     * Service Constructor
     *
     * @param array  $configuration Splash Sylius Bundle Configuration
     * @param string $locale        Shop Default Locale Code
     * @param string $publicDir     Sylius Public Directory
     */
    public function __construct(array $configuration, string $locale, string $publicDir)
    {
        $this->defaultChannel = (string) ($configuration["default_channel"] ?? self::AUTO_CHANNEL);
        $this->weightsUnit = (string) ($configuration["units"]["weights"] ?? "kg");
        $this->dimensionsUnit = (string) ($configuration["units"]["dimensions"] ?? "m");
        $this->paymentMethods = array_replace(
            SyliusPaymentMethods::METHODS,
            (array) ($configuration["payment_methods"] ?? array())
        );
        $this->paymentGateways = array_replace(
            SyliusPaymentMethods::GATEWAYS,
            (array) ($configuration["payment_gateways"] ?? array())
        );
        $this->locale = $locale;
        $this->imagesFolder = $publicDir.self::IMAGES_PATH;
        $this->invoices = (bool) ($configuration["features"]["invoices"] ?? true);
        $this->configureLogistic($configuration);
        //====================================================================//
        // Validate Configuration
        Assert::stringNotEmpty($this->defaultChannel, "Splash Sylius: Default Channel must be defined");
        Assert::stringNotEmpty($this->locale, "Splash Sylius: Shop Default Locale must be defined");
        Assert::allStringNotEmpty($this->paymentMethods, "Splash Sylius: Payment Methods must map to Splash codes");
        Assert::allStringNotEmpty($this->paymentGateways, "Splash Sylius: Payment Gateways must map to Splash codes");
    }

    /**
     * Check if Invoices Feature is Enabled
     */
    public function isInvoicesEnabled(): bool
    {
        return $this->invoices;
    }

    /**
     * Get Code of Sylius Default Channel for Splash
     */
    public function getDefaultChannelCode(): string
    {
        return $this->defaultChannel;
    }

    /**
     * Get Shop Default Locale Code
     */
    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * Get Absolute Path of Sylius Images Storage
     */
    public function getImagesFolder(): string
    {
        return $this->imagesFolder;
    }

    /**
     * Get Default Weights Unit
     */
    public function getWeightsUnit(): string
    {
        return $this->weightsUnit;
    }

    /**
     * Get Default Dimensions Unit
     */
    public function getDimensionsUnit(): string
    {
        return $this->dimensionsUnit;
    }

    /**
     * Get Payment Methods Mapping: Sylius Code => Splash Payment Method Code
     *
     * Configured entries merged over default mapping.
     *
     * @return array<string, string>
     */
    public function getPaymentMethods(): array
    {
        return $this->paymentMethods;
    }

    /**
     * Get Payment Gateways Mapping: Sylius Gateway Factory => Splash Payment Method Code
     *
     * Configured entries merged over default mapping.
     *
     * @return array<string, string>
     */
    public function getPaymentGateways(): array
    {
        return $this->paymentGateways;
    }
}
