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
        $this->locale = $locale;
        $this->imagesFolder = $publicDir.self::IMAGES_PATH;
        //====================================================================//
        // Validate Configuration
        Assert::stringNotEmpty($this->defaultChannel, "Splash Sylius: Default Channel must be defined");
        Assert::stringNotEmpty($this->locale, "Splash Sylius: Shop Default Locale must be defined");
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
}
