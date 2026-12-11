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

namespace Splash\SyliusSplashPlugin\EventListener;

use Splash\Bundle\Helpers\Doctrine\AbstractEntityListener;

/**
 * Base Doctrine Entity Listener for Sylius Entities
 *
 * One listener per Sylius entity, registered with #[AsEntityListener]
 * on the entity class configured in Sylius resources (%sylius.model.xxx.class%).
 * Commits are deferred after the Doctrine flush & transaction (php-bundle queue),
 * so Splash never reads objects before changes are saved.
 */
abstract class AbstractSyliusListener extends AbstractEntityListener
{
    /**
     * Username used for Commits
     *
     * @var string
     */
    protected static string $username = "Sylius Bundle";

    /**
     * @inheritDoc
     */
    protected static function getComment(array $objectIds, string $action): string
    {
        return sprintf("Change Committed on Sylius: %s - %s", implode(", ", $objectIds), ucfirst($action));
    }
}
