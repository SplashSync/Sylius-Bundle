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

use DateTime;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\Assert;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\InlineHelper;
use Splash\SyliusSplashPlugin\Dictionary\SyliusAttributeTypes;
use Splash\SyliusSplashPlugin\Helpers\AttributeValueTransformer as Transformer;
use Splash\SyliusSplashPlugin\Objects\Product;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Sylius\Component\Attribute\Factory\AttributeFactoryInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Product\Model\ProductAttribute;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Splash Sylius Product Attributes: Values Data Transformer
 */
class Unit09AttributesTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Test Attributes Created for the Splash Test Suite: Code => Type, Translatable, Configuration
     *
     * Created by this test, before the Splash validator suites: their fields are then tested too.
     * Text, integer & percent attributes come with Sylius fixtures.
     */
    private const ATTRIBUTES = array(
        "splash_checkbox" => array("checkbox", false, array()),
        "splash_select" => array("select", true, array("multiple" => false, "choices" => self::CHOICES)),
        "splash_multiselect" => array("select", false, array("multiple" => true, "choices" => self::CHOICES)),
    );

    /**
     * Test Select Attributes Choices
     */
    private const CHOICES = array(
        "splash-red" => array("en_US" => "Red", "fr_FR" => "Rouge"),
        "splash-blue" => array("en_US" => "Blue", "fr_FR" => "Bleu"),
        "splash-green" => array("en_US" => "Green", "fr_FR" => "Vert"),
    );

    /**
     * Create Test Attributes: a Field per Attribute, per Language if Translatable
     */
    public function testCreateAttributes(): void
    {
        $this->touchAttributes();
        $fieldIds = array_keys((array) $this->getProductObject()->fields());
        foreach (self::ATTRIBUTES as $code => list(, $translatable)) {
            $baseId = SyliusAttributeTypes::toFieldId($code);
            $fields = array_filter($fieldIds, static fn (string $fieldId): bool => str_starts_with($fieldId, $baseId));
            Assert::assertContains($baseId, $fields);
            Assert::assertSame($translatable, count($fields) > 1, $code);
        }
    }

    /**
     * Test Attributes are Written & Read Back
     */
    public function testWriteAttributes(): void
    {
        $variants = $this->getSyliusService("sylius.repository.product_variant");
        Assert::assertInstanceOf(ObjectRepository::class, $variants);
        $variant = $variants->findOneBy(array());
        Assert::assertInstanceOf(ProductVariantInterface::class, $variant);
        $objectId = (string) $variant->getId();
        $data = array(
            SyliusAttributeTypes::toFieldId("splash_checkbox") => true,
            SyliusAttributeTypes::toFieldId("splash_select") => "Blue",
            SyliusAttributeTypes::toFieldId("splash_multiselect") => InlineHelper::fromArray(array("Red", "Green")),
        );
        $object = $this->getProductObject();
        Assert::assertSame($objectId, $object->set($objectId, $data));
        Assert::assertEquals($data, array_intersect_key((array) $object->get($objectId, array_keys($data)), $data));
    }

    /**
     * Attributes Fields Ids are Prefixed
     */
    public function testFieldIds(): void
    {
        Assert::assertSame("attribute_brand", SyliusAttributeTypes::toFieldId("brand"));
        Assert::assertSame("brand", SyliusAttributeTypes::toCode("attribute_brand"));
        Assert::assertNull(SyliusAttributeTypes::toCode("attribute_"));
        Assert::assertNull(SyliusAttributeTypes::toCode("brand"));
    }

    /**
     * Scalar Attributes are Converted Both Ways
     */
    public function testScalarValues(): void
    {
        $checkbox = self::buildAttribute("checkbox");
        Assert::assertSame(SplFields::BOOL, Transformer::getFieldType($checkbox));
        Assert::assertFalse(Transformer::toSplash($checkbox, null, "en_US"));
        Assert::assertFalse(Transformer::toSylius($checkbox, "0", "en_US"));
        Assert::assertTrue(Transformer::toSylius($checkbox, "1", "en_US"));

        $integer = self::buildAttribute("integer");
        Assert::assertSame(12, Transformer::toSplash($integer, 12, "en_US"));
        Assert::assertSame(12, Transformer::toSylius($integer, "12", "en_US"));
        Assert::assertNull(Transformer::toSylius($integer, "", "en_US"));

        $percent = self::buildAttribute("percent");
        Assert::assertSame(SplFields::DOUBLE, Transformer::getFieldType($percent));
        Assert::assertSame(0.1, Transformer::toSylius($percent, 0.1, "en_US"));

        $date = self::buildAttribute("date");
        Assert::assertSame("2026-12-09", Transformer::toSplash($date, new DateTime("2026-12-09 10:00"), "en_US"));
        Assert::assertInstanceOf(DateTime::class, Transformer::toSylius($date, "2026-12-09", "en_US"));

        $text = self::buildAttribute("text");
        Assert::assertSame("Cotton", Transformer::toSylius($text, "Cotton", "en_US"));
        Assert::assertNull(Transformer::toSylius($text, null, "en_US"));

        Assert::assertNull(Transformer::getFieldType(self::buildAttribute("custom_plugin_type")));
    }

    /**
     * Select Attributes Exchange Choices Labels, in Field Language
     */
    public function testSelectValues(): void
    {
        $choices = array(
            "uuid-red" => array("en_US" => "Red", "fr_FR" => "Rouge"),
            "uuid-blue" => array("en_US" => "Blue", "fr_FR" => "Bleu"),
        );
        $single = self::buildAttribute("select", array("choices" => $choices, "multiple" => false));
        Assert::assertSame(SplFields::VARCHAR, Transformer::getFieldType($single));
        Assert::assertSame(
            array("uuid-red" => "Rouge", "uuid-blue" => "Bleu"),
            Transformer::getChoices($single, "fr_FR")
        );
        Assert::assertSame("Rouge", Transformer::toSplash($single, array("uuid-red"), "fr_FR"));
        Assert::assertSame(array("uuid-blue"), Transformer::toSylius($single, "Blue", "en_US"));
        Assert::assertNull(Transformer::toSylius($single, "Green", "en_US"));

        $multiple = self::buildAttribute("select", array("choices" => $choices, "multiple" => true));
        Assert::assertSame(SplFields::INLINE, Transformer::getFieldType($multiple));
        $inline = Transformer::toSplash($multiple, array("uuid-red", "uuid-blue"), "en_US");
        Assert::assertIsString($inline);
        Assert::assertSame(
            array("uuid-red", "uuid-blue"),
            Transformer::toSylius($multiple, $inline, "en_US")
        );
    }

    /**
     * Create Test Attributes if Missing
     */
    private function touchAttributes(): void
    {
        $repository = $this->getSyliusService("sylius.repository.product_attribute");
        $factory = $this->getSyliusService("sylius.factory.product_attribute");
        $manager = $this->getSyliusService("sylius.manager.product_attribute");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        Assert::assertInstanceOf(AttributeFactoryInterface::class, $factory);
        Assert::assertInstanceOf(ObjectManager::class, $manager);
        foreach (self::ATTRIBUTES as $code => list($type, $translatable, $configuration)) {
            if ($repository->findOneBy(array("code" => $code))) {
                continue;
            }
            $attribute = $factory->createTyped($type);
            $attribute->setCode($code);
            $attribute->setTranslatable($translatable);
            $attribute->setConfiguration($configuration);
            $attribute->setCurrentLocale("en_US");
            $attribute->setFallbackLocale("en_US");
            $attribute->setName(ucwords(str_replace("_", " ", $code)));
            $manager->persist($attribute);
        }
        $manager->flush();
    }

    /**
     * Get Splash Product Object Service
     */
    private function getProductObject(): Product
    {
        $object = $this->getSyliusService(Product::class);
        Assert::assertInstanceOf(Product::class, $object);

        return $object;
    }

    /**
     * Build a Product Attribute
     *
     * @param array<string, mixed> $configuration
     */
    private static function buildAttribute(string $type, array $configuration = array()): ProductAttribute
    {
        $attribute = new ProductAttribute();
        $attribute->setCode("test_".$type);
        $attribute->setType($type);
        $attribute->setConfiguration($configuration);

        return $attribute;
    }
}
