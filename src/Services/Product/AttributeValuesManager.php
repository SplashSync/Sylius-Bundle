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

namespace Splash\SyliusSplashPlugin\Services\Product;

use Splash\SyliusSplashPlugin\Helpers\AttributeValueTransformer as Transformer;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Component\Product\Model\ProductAttributeInterface as Attribute;
use Sylius\Component\Product\Model\ProductAttributeValueInterface as Value;
use Sylius\Component\Product\Model\ProductInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Product Attributes Values Manager
 * Read & Write Sylius Product Attributes, converted by the Attribute Value Transformer
 *
 * Product attributes are shared by all variants of a product.
 */
class AttributeValuesManager
{
    /**
     * Supported Product Attributes, by Code
     *
     * @var null|array<string, Attribute>
     */
    private ?array $attributes = null;

    /**
     * Service Constructor
     *
     * @param RepositoryInterface<Attribute> $productAttributeRepository
     * @param FactoryInterface<Value>        $productAttributeValueFactory
     */
    public function __construct(
        private readonly RepositoryInterface $productAttributeRepository,
        private readonly FactoryInterface $productAttributeValueFactory,
    ) {
    }

    /**
     * Get Supported Product Attributes, by Position
     *
     * @return array<string, Attribute>
     */
    public function getAttributes(): array
    {
        if (null === $this->attributes) {
            $this->attributes = array();
            foreach ($this->productAttributeRepository->findBy(array(), array("position" => "ASC")) as $attribute) {
                if (Transformer::getFieldType($attribute)) {
                    $this->attributes[(string) $attribute->getCode()] = $attribute;
                }
            }
        }

        return $this->attributes;
    }

    /**
     * Get a Supported Product Attribute by Code
     */
    public function getAttribute(string $code): ?Attribute
    {
        return $this->getAttributes()[$code] ?? null;
    }

    /**
     * Read a Product Attribute, as Splash Field Data
     */
    public function getValue(
        ProductInterface $product,
        Attribute $attribute,
        LocaleInterface $locale
    ): null|bool|float|int|string {
        $values = $this->findValues($product, $attribute, $locale);
        $value = $values[(string) $locale->getCode()] ?? (reset($values) ?: null);

        return Transformer::toSplash($attribute, $value?->getValue(), (string) $locale->getCode());
    }

    /**
     * Write a Product Attribute from Splash Field Data
     *
     * @return bool True if Product was Updated
     */
    public function setValue(
        ProductInterface $product,
        Attribute $attribute,
        LocaleInterface $locale,
        mixed $data
    ): bool {
        $newValue = Transformer::toSylius($attribute, $data, (string) $locale->getCode());
        $values = $this->findValues($product, $attribute, $locale);
        //====================================================================//
        // Empty Value => Remove Attribute from Product
        if (null === $newValue) {
            foreach ($values as $value) {
                $product->removeAttribute($value);
            }

            return !empty($values);
        }
        //====================================================================//
        // No Value => Create Attribute Value
        if (empty($values)) {
            $value = $this->productAttributeValueFactory->createNew();
            $value->setAttribute($attribute);
            $value->setLocaleCode($attribute->isTranslatable() ? $locale->getCode() : null);
            $product->addAttribute($value);
            $values = array($value);
        }
        //====================================================================//
        // Update Changed Values
        $updated = false;
        foreach ($values as $value) {
            if ($value->getValue() != $newValue) {
                $value->setValue($newValue);
                $updated = true;
            }
        }

        return $updated;
    }

    /**
     * Find Product Attribute Values, by Locale Code
     *
     * Translatable attributes with a field per language: value in field language only.
     *
     * @return array<string, Value>
     */
    private function findValues(ProductInterface $product, Attribute $attribute, LocaleInterface $locale): array
    {
        $values = array();
        foreach ($product->getAttributes() as $value) {
            if (!($value instanceof Value) || ($value->getCode() !== $attribute->getCode())) {
                continue;
            }
            if (!Transformer::isTranslated($attribute) || ($value->getLocaleCode() === $locale->getCode())) {
                $values[(string) $value->getLocaleCode()] = $value;
            }
        }

        return $values;
    }
}
