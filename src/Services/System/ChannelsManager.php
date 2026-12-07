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
use Sylius\Component\Channel\Repository\ChannelRepositoryInterface;
use Sylius\Component\Core\Model\ChannelInterface;

/**
 * Access to Sylius Channels for Splash
 */
class ChannelsManager
{
    /**
     * Sylius Default Channel for Splash, loaded on first access
     */
    private ?ChannelInterface $defaultChannel = null;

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
     * @throws Exception
     */
    public function getDefaultChannel(): ChannelInterface
    {
        if (!isset($this->defaultChannel)) {
            //====================================================================//
            // Detect Default Channel for Splash
            $channel = $this->channelRepository->findOneByCode($this->configuration->getDefaultChannelCode());
            if (!($channel instanceof ChannelInterface)) {
                throw new Exception("Splash Bundle: Unable to Identify Default Sylius Channel");
            }
            //====================================================================//
            // Reload Channel from Entity Manager
            $defaultChannel = $this->entityManager->find(get_class($channel), $channel->getId());
            if (!($defaultChannel instanceof ChannelInterface)) {
                throw new Exception("Splash Bundle: Unable to Identify Default Sylius Channel");
            }
            $this->defaultChannel = $defaultChannel;
        }

        return $this->defaultChannel;
    }

    /**
     * Get All Sylius Channels
     *
     * @return ChannelInterface[]
     */
    public function getChannels(): array
    {
        return array_values(array_filter(
            $this->channelRepository->findAll(),
            static fn ($channel): bool => $channel instanceof ChannelInterface
        ));
    }

    /**
     * Get Channel Suffix for Splash Fields Identifiers
     *
     * Every channel is suffixed, the default one included: this is the
     * published fields contract (i.e. "price_fashion_web"), keep it stable.
     */
    public function getChannelSuffix(ChannelInterface $channel): string
    {
        return "_".strtolower((string) $channel->getCode());
    }
}
