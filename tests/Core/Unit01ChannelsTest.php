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

namespace Test\Splash\SyliusSplashPlugin\Core;

use PHPUnit\Framework\Assert;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Channels Manager: Default Channel & Fields Suffixes
 */
class Unit01ChannelsTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Default Channel is Resolved & Unique
     */
    public function testDefaultChannel(): void
    {
        $channels = $this->getChannelsManager();
        Assert::assertNotEmpty($channels->getChannels(), "No Sylius Channel Available");
        $default = $channels->getDefaultChannel();
        Assert::assertTrue($channels->isDefaultChannel($default));
        //====================================================================//
        // Only One Default Channel
        $defaults = array_filter(
            $channels->getChannels(),
            static fn ($channel): bool => $channels->isDefaultChannel($channel)
        );
        Assert::assertCount(1, $defaults);
    }

    /**
     * Default Channel Fields have No Suffix, Others are Suffixed by Code
     */
    public function testChannelsSuffixes(): void
    {
        $channels = $this->getChannelsManager();
        foreach ($channels->getChannels() as $channel) {
            $expected = $channels->isDefaultChannel($channel)
                ? ""
                : "_".strtolower((string) $channel->getCode())
            ;
            Assert::assertSame($expected, $channels->getChannelSuffix($channel));
        }
    }
}
