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

namespace Splash\SyliusSplashPlugin\Dictionary;

use Splash\Core\Dictionary\SplFields;
use Sylius\Component\Attribute\AttributeType\CheckboxAttributeType;
use Sylius\Component\Attribute\AttributeType\DateAttributeType;
use Sylius\Component\Attribute\AttributeType\DatetimeAttributeType;
use Sylius\Component\Attribute\AttributeType\FloatAttributeType;
use Sylius\Component\Attribute\AttributeType\IntegerAttributeType;
use Sylius\Component\Attribute\AttributeType\PercentAttributeType;
use Sylius\Component\Attribute\AttributeType\SelectAttributeType;
use Sylius\Component\Attribute\AttributeType\TextareaAttributeType;
use Sylius\Component\Attribute\AttributeType\TextAttributeType;

/**
 * Mapping of Sylius Product Attributes Types to Splash Fields
 *
 * Attributes fields ids are prefixed, their microdata is the attribute name in default
 * language: they map with same name attributes of other applications (PIM, shops...).
 */
class SyliusAttributeTypes
{
    /**
     * Prefix of Product Attributes Fields Ids
     */
    public const PREFIX = "attribute_";

    /**
     * Microdata Item Type of Product Attributes Fields
     */
    public const ITEM_TYPE = "http://schema.org/Product";

    /**
     * Fields Group of Product Attributes
     */
    public const GROUP = "Attributes";

    /**
     * Sylius Attribute Type => Splash Field Type
     *
     * Select attributes with multiple values are inline fields.
     * Attributes of other types (custom plugins) are ignored.
     *
     * @var array<string, string>
     */
    public const TYPES = array(
        TextAttributeType::TYPE => SplFields::VARCHAR,
        TextareaAttributeType::TYPE => SplFields::TEXT,
        CheckboxAttributeType::TYPE => SplFields::BOOL,
        IntegerAttributeType::TYPE => SplFields::INT,
        FloatAttributeType::TYPE => SplFields::DOUBLE,
        PercentAttributeType::TYPE => SplFields::DOUBLE,
        DateAttributeType::TYPE => SplFields::DATE,
        DatetimeAttributeType::TYPE => SplFields::DATETIME,
        SelectAttributeType::TYPE => SplFields::VARCHAR,
    );

    /**
     * Get Splash Field Id of a Sylius Attribute Code
     */
    public static function toFieldId(string $code): string
    {
        return self::PREFIX.$code;
    }

    /**
     * Get Sylius Attribute Code of a Splash Field Id, Null if not an Attribute Field
     */
    public static function toCode(string $fieldId): ?string
    {
        if (!str_starts_with($fieldId, self::PREFIX) || (strlen($fieldId) <= strlen(self::PREFIX))) {
            return null;
        }

        return substr($fieldId, strlen(self::PREFIX));
    }
}
