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

namespace Splash\SyliusSplashPlugin\Helpers;

use DateTime;
use DateTimeInterface;
use Exception;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\DatesHelper;
use Splash\Core\Helpers\InlineHelper;
use Splash\SyliusSplashPlugin\Dictionary\SyliusAttributeTypes;
use Sylius\Component\Attribute\AttributeType\SelectAttributeType;
use Sylius\Component\Attribute\Model\AttributeInterface;

/**
 * Data Transformer between Sylius Product Attributes Values & Splash Fields Data
 *
 * Values are converted according to the Splash field type of the attribute.
 * - Percent attributes are stored as ratios by Sylius (0.1 = 10%): given as is.
 * - Select attributes store choices keys: Splash gets & sends choices labels, in the field language.
 *   Multiple selects are inline fields.
 * - An empty value removes the attribute value from the product. Checkbox false is a value.
 */
class AttributeValueTransformer
{
    /**
     * Get Splash Field Type of a Sylius Attribute, Null if Not Supported
     */
    public static function getFieldType(AttributeInterface $attribute): ?string
    {
        $type = SyliusAttributeTypes::TYPES[(string) $attribute->getType()] ?? null;
        if ($type && self::isMultipleSelect($attribute)) {
            return SplFields::INLINE;
        }

        return $type;
    }

    /**
     * Get Select Attribute Choices Labels, in a Language
     *
     * @return array<string, string> Choice Key => Label
     */
    public static function getChoices(AttributeInterface $attribute, string $locale): array
    {
        if (!self::isSelect($attribute)) {
            return array();
        }
        $choices = array();
        $configured = $attribute->getConfiguration()["choices"] ?? array();
        foreach (is_array($configured) ? $configured : array() as $key => $labels) {
            $labels = is_array($labels) ? array_filter($labels, "is_scalar") : array();
            $label = $labels[$locale] ?? reset($labels);
            $choices[(string) $key] = (false === $label) ? (string) $key : (string) $label;
        }

        return $choices;
    }

    /**
     * Convert a Sylius Attribute Value to Splash Field Data
     */
    public static function toSplash(
        AttributeInterface $attribute,
        mixed $value,
        string $locale
    ): null|bool|float|int|string {
        if (self::isSelect($attribute)) {
            return self::selectToSplash($attribute, $value, $locale);
        }

        return match (self::getFieldType($attribute)) {
            SplFields::BOOL => (bool) $value,
            SplFields::INT => is_numeric($value) ? (int) $value : null,
            SplFields::DOUBLE => is_numeric($value) ? (float) $value : null,
            SplFields::DATE => ($value instanceof DateTimeInterface) ? $value->format(DatesHelper::DATE_CAST) : null,
            SplFields::DATETIME => ($value instanceof DateTimeInterface)
                ? $value->format(DatesHelper::DATETIME_CAST)
                : null,
            default => is_scalar($value) ? (string) $value : null,
        };
    }

    /**
     * Convert Splash Field Data to a Sylius Attribute Value, Null to Remove the Value
     */
    public static function toSylius(AttributeInterface $attribute, mixed $data, string $locale): mixed
    {
        $fieldType = self::getFieldType($attribute);
        if (SplFields::BOOL === $fieldType) {
            return !empty($data);
        }
        if ((null === $data) || ("" === $data) || !is_scalar($data)) {
            return null;
        }
        if (self::isSelect($attribute)) {
            return self::selectToSylius($attribute, (string) $data, $locale);
        }

        return match ($fieldType) {
            SplFields::INT => is_numeric($data) ? (int) $data : null,
            SplFields::DOUBLE => is_numeric($data) ? (float) $data : null,
            SplFields::DATE, SplFields::DATETIME => self::toDateTime((string) $data),
            default => (string) $data,
        };
    }

    /**
     * Check if Attribute has a Field per Language
     *
     * Sylius translatable attributes, of any type, have a value per language, that may differ.
     */
    public static function isTranslated(AttributeInterface $attribute): bool
    {
        return $attribute->isTranslatable();
    }

    /**
     * Get Select Attribute Field Choices: Labels in a Language
     *
     * @return array<string, string> Label => Label
     */
    public static function getFieldChoices(AttributeInterface $attribute, string $locale): array
    {
        $labels = array_values(self::getChoices($attribute, $locale));

        return array_combine($labels, $labels);
    }

    /**
     * Check if Attribute is a Select
     */
    private static function isSelect(AttributeInterface $attribute): bool
    {
        return SelectAttributeType::TYPE === $attribute->getType();
    }

    /**
     * Check if Attribute is a Select with Multiple Values
     */
    private static function isMultipleSelect(AttributeInterface $attribute): bool
    {
        return self::isSelect($attribute) && !empty($attribute->getConfiguration()["multiple"]);
    }

    /**
     * Convert Select Choices Keys to Labels
     */
    private static function selectToSplash(AttributeInterface $attribute, mixed $value, string $locale): ?string
    {
        $choices = self::getChoices($attribute, $locale);
        $labels = array();
        foreach (is_array($value) ? $value : array($value) as $key) {
            if (is_scalar($key) && isset($choices[(string) $key])) {
                $labels[] = $choices[(string) $key];
            }
        }
        if (self::isMultipleSelect($attribute)) {
            return InlineHelper::fromArray($labels);
        }

        return $labels[0] ?? null;
    }

    /**
     * Convert Select Choices Labels to Keys, Unknown Labels are Ignored
     *
     * @return null|string[]
     */
    private static function selectToSylius(AttributeInterface $attribute, string $data, string $locale): ?array
    {
        $choices = self::getChoices($attribute, $locale);
        $labels = self::isMultipleSelect($attribute) ? InlineHelper::toArray($data) : array($data);
        $keys = array();
        foreach ($labels as $label) {
            $key = array_search($label, $choices, true);
            if (false === $key) {
                $key = isset($choices[(string) $label]) ? (string) $label : null;
            }
            if (null !== $key) {
                $keys[] = (string) $key;
            }
        }

        return $keys ? array_values(array_unique($keys)) : null;
    }

    /**
     * Parse a Splash Date or Datetime
     */
    private static function toDateTime(string $data): ?DateTime
    {
        try {
            return new DateTime($data);
        } catch (Exception) {
            return null;
        }
    }
}
