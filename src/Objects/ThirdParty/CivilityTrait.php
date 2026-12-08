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

namespace Splash\SyliusSplashPlugin\Objects\ThirdParty;

use Splash\Core\Dictionary\Objects\ThirdParty\Civility;
use Splash\Templates\ThirdPartyFields;
use Sylius\Component\Customer\Model\CustomerInterface;

/**
 * Sylius Customers Civility Fields
 *
 * Sylius genders are male, female or unknown: unknown is exchanged as an
 * empty civility, a Splash "neutral" civility is stored as unknown.
 */
trait CivilityTrait
{
    /**
     * Sylius Genders to Splash Normalized Civility Types
     *
     * @var array<string, string>
     */
    private static array $civilityMap = array(
        CustomerInterface::MALE_GENDER => Civility::MALE,
        CustomerInterface::FEMALE_GENDER => Civility::FEMALE,
    );

    /**
     * Build Fields using FieldFactory
     */
    public function buildCivilityFields(): void
    {
        //====================================================================//
        // Civility Type (Normalized)
        $this->fieldsFactory()
            ->createFromTemplate("gender_type", ThirdPartyFields::CIVILITY)
            ->isLogged()
        ;
        //====================================================================//
        // Sylius has no Non Binary Gender => Only Male & Female are Choices
        $this->fieldsFactory()->current()?->setChoices(array(
            Civility::MALE => Civility::ALL[Civility::MALE],
            Civility::FEMALE => Civility::ALL[Civility::FEMALE],
        ));
        //====================================================================//
        // Civility Name (Translated)
        $this->fieldsFactory()
            ->createFromTemplate("gender", ThirdPartyFields::CIVILITY_NAME)
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getCivilityFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            case 'gender_type':
                $this->out[$fieldName] = Civility::toSplash($this->object->getGender(), self::$civilityMap);

                break;
            case 'gender':
                $this->out[$fieldName] = $this->locator
                    ->getCustomerGendersManager()
                    ->getName($this->object->getGender())
                ;

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     *
     * @param string $fieldName Field Identifier / Name
     * @param mixed  $fieldData Field Data
     */
    public function setCivilityFields(string $fieldName, $fieldData): void
    {
        if ('gender_type' != $fieldName) {
            return;
        }
        unset($this->in[$fieldName]);
        //====================================================================//
        // Convert Splash Civility to Sylius Gender (Unknown by Default)
        $gender = Civility::toApp(is_string($fieldData) ? $fieldData : null, self::$civilityMap)
            ?? CustomerInterface::UNKNOWN_GENDER
        ;
        if ($gender !== $this->object->getGender()) {
            $this->object->setGender($gender);
            $this->needUpdate();
        }
    }
}
