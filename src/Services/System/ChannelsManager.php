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

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Splash\Core\Client\Splash;
use Sylius\Component\Channel\Repository\ChannelRepositoryInterface;
use Sylius\Component\Core\Model\ChannelInterface;

/**
 * Access to Sylius Channels for Splash
 *
 * Channels are loaded once (findAll) and kept by code. Sylius has no
 * "default channel" setting: unless a channel code is configured, the first
 * channel is the default one.
 */
class ChannelsManager
{
    /**
     * Sylius Channels, Indexed by Code (Loaded on First Access)
     *
     * @var null|array<string, ChannelInterface>
     */
    private ?array $channels = null;

    /**
     * Service Constructor
     */
    public function __construct(
        private readonly ChannelRepositoryInterface $channelRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfigurationManager $configuration,
    ) {
    }

    /**
     * Get Sylius Default Channel for Splash
     *
     * Configured channel code, or first channel when none is configured
     * (or when the configured channel does not exist).
     *
     * @throws Exception
     */
    public function getDefaultChannel(): ChannelInterface
    {
        $channels = $this->getChannelsByCode();
        $code = $this->configuration->getDefaultChannelCode();
        //====================================================================//
        // Configured Channel
        if (isset($channels[$code])) {
            return $channels[$code];
        }
        if (ConfigurationManager::AUTO_CHANNEL !== $code) {
            Splash::log()->war(sprintf("Splash Bundle: Channel %s not found, first channel used", $code));
        }
        //====================================================================//
        // First Available Channel
        $channel = reset($channels);
        if (!$channel) {
            throw new Exception("Splash Bundle: No Sylius Channel Available");
        }

        return $channel;
    }

    /**
     * Check if a Channel is the Default Channel for Splash
     *
     * @throws Exception
     */
    public function isDefaultChannel(ChannelInterface $channel): bool
    {
        return $channel->getCode() === $this->getDefaultChannel()->getCode();
    }

    /**
     * Get All Sylius Channels
     *
     * @return ChannelInterface[]
     */
    public function getChannels(): array
    {
        return array_values($this->getChannelsByCode());
    }

    /**
     * Get Channel Suffix for Splash Fields Identifiers
     *
     * Default channel fields have no suffix (i.e. "price"), other channels
     * fields are suffixed by the channel code (i.e. "price_fashion_web").
     *
     * @throws Exception
     */
    public function getChannelSuffix(ChannelInterface $channel): string
    {
        return $this->isDefaultChannel($channel) ? "" : "_".strtolower((string) $channel->getCode());
    }

    /**
     * Get Sylius Channels Indexed by Code
     *
     * Reloaded if the entity manager was cleared (channels no more managed).
     *
     * @return array<string, ChannelInterface>
     */
    private function getChannelsByCode(): array
    {
        $first = $this->channels ? reset($this->channels) : null;
        if (null === $this->channels || ($first && !$this->entityManager->contains($first))) {
            $this->channels = array();
            foreach ($this->channelRepository->findAll() as $channel) {
                if ($channel instanceof ChannelInterface && $channel->getCode()) {
                    $this->channels[(string) $channel->getCode()] = $channel;
                }
            }
        }

        return $this->channels;
    }
}
