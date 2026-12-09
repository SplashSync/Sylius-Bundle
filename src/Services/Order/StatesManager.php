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

namespace Splash\SyliusSplashPlugin\Services\Order;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sylius Orders Raw States: Readable Values
 *
 * Sylius translates its states with "sylius.ui.{state}" keys (messages domain), as shown in admin.
 * The plugin never adds its own translations: a state without Sylius translation stays raw.
 */
class StatesManager
{
    /**
     * Sylius States Translations Keys Prefix
     */
    public const TRANS_PREFIX = "sylius.ui.";

    /**
     * Sylius States Translations Domain
     */
    public const TRANS_DOMAIN = "messages";

    /**
     * Service Constructor
     */
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Get Readable Raw State: "[state] Translated Label", or "[state]" if Sylius has no Translation
     *
     * @param null|string $state Sylius Raw State
     */
    public function getReadable(?string $state): ?string
    {
        if (empty($state)) {
            return null;
        }
        $key = self::TRANS_PREFIX.$state;
        $label = $this->translator->trans($key, array(), self::TRANS_DOMAIN);

        return (empty($label) || ($label === $key))
            ? sprintf("[%s]", $state)
            : sprintf("[%s] %s", $state, $label)
        ;
    }
}
