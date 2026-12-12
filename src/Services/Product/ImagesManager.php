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

use ArrayObject;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface as Manager;
use Exception;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Splash\Core\Client\Splash;
use Splash\Core\Helpers\ImagesHelper;
use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Sylius\Component\Core\Model\ImageInterface;
use Sylius\Component\Core\Model\ImagesAwareInterface;
use Sylius\Component\Core\Model\ProductImageInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Product\Model\ProductInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface as Router;

/**
 * Product Images Manager
 * Manage Access to Products Images
 *
 * @SuppressWarnings(CouplingBetweenObjects)
 */
class ImagesManager
{
    /**
     * Product Current Images Collection
     *
     * @var Collection
     */
    private Collection $currentImages;

    /**
     * Service Constructor
     */
    public function __construct(
        private readonly Router $router,
        private readonly Manager $productImageManager,
        private readonly FactoryInterface $productImageFactory,
        private readonly CacheManager $cache,
        private readonly ConfigurationManager $configuration,
    ) {
    }

    //====================================================================//
    // PUBLIC METHODS
    //====================================================================//

    /**
     * Get Product Images, in Display Order
     *
     * Sylius 2.x images are sortable, but the Doctrine collection is ordered
     * by id: images are sorted by position (images without position last).
     * Sylius 1.x images have no position: collection order (by id) is kept.
     *
     * @return ProductImageInterface[]
     */
    public function getImages(ImagesAwareInterface $product): array
    {
        $images = array_values(array_filter(
            $product->getImages()->toArray(),
            static fn ($image): bool => $image instanceof ProductImageInterface
        ));
        if (!$this->isSortable()) {
            return $images;
        }
        //====================================================================//
        // Stable Sort by Position (PHP 8): same positions keep collection order
        usort($images, static fn (ProductImageInterface $first, ProductImageInterface $second): int => (
            self::getImagePosition($first) <=> self::getImagePosition($second)
        ));

        return $images;
    }

    /**
     * Check if Image is Visible for this Product Variant
     *
     * @param ProductVariantInterface $variant
     * @param ProductImageInterface   $image
     *
     * @return bool
     */
    public function isVisible(ProductVariantInterface $variant, ProductImageInterface $image): bool
    {
        //====================================================================//
        // Check Image has Selected Variants
        if (0 == count($image->getProductVariants())) {
            return true;
        }

        //====================================================================//
        // Check Image is Visible in this Variant
        return $image->hasProductVariant($variant);
    }

    /**
     * Get Image Splash Field Data: Products & Taxons Images
     *
     * @param ImageInterface $image
     *
     * @return array|false
     */
    public function getImageField(ImageInterface $image)
    {
        //====================================================================//
        // Generate Images Base Path
        $imgPath = $this->configuration->getImagesFolder();
        //====================================================================//
        // Safety Check => Image Exists
        $imgDir = $imgPath.dirname((string) $image->getPath())."/";
        $imgFile = basename((string) $image->getPath());
        if (!is_file($imgDir.$imgFile)) {
            return false;
        }
        //====================================================================//
        // Generate Public Url
        $imgUrl = $this->router->generate(
            "liip_imagine_filter",
            array("filter" => "sylius_large", "path" => $image->getPath()),
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        //====================================================================//
        // Image Name: Sylius Image Type is optional, fallback on File Name
        $imgName = (string) $image->getType() ?: pathinfo($imgFile, PATHINFO_FILENAME);

        //====================================================================//
        // Add Image
        return ImagesHelper::encode($imgName, $imgFile, $imgDir, $imgUrl);
    }

    /**
     * Set Product Images
     *
     * @param ProductVariantInterface $variant
     * @param array[]                 $fieldData
     *
     * @throws Exception
     *
     * @return bool True if Product Images were Modified
     */
    public function setImages(ProductVariantInterface $variant, array $fieldData): bool
    {
        //====================================================================//
        // Get Current product Images Collection
        $product = $variant->getProduct();
        if (!($product instanceof ImagesAwareInterface)) {
            return false;
        }
        $this->currentImages = $product->getImages();
        //====================================================================//
        // Filter Received Images List
        $inImages = self::sortByPosition(
            array_values(array_filter($fieldData, static fn ($inImage) => !empty($inImage["image"])))
        );
        //====================================================================//
        // Sylius 2.x: Images are Sortable => Reuse Existing Images by Md5
        // Sylius 1.x: Images are Sorted by Id => Update Images Slot by Slot
        $sortable = $this->isSortable();
        /** @var ProductImageInterface[] $available */
        $available = $this->getImages($product);
        $matched = $sortable ? $this->matchImages($available, $inImages) : array();
        $updated = false;
        //====================================================================//
        // Walk on Received Images
        foreach ($inImages as $index => $inImage) {
            //====================================================================//
            // Use Matched Image, Next Available Slot or Create A New One
            $productImage = $matched[$index] ?? array_shift($available);
            if (!($productImage instanceof ProductImageInterface)) {
                $productImage = $this->addImage($variant, $inImage["image"]);
                $updated = true;
            }
            //====================================================================//
            // Update Image Contents, Name, Visibility & Position
            $updated = $this->updateImageData($productImage, $variant, $inImage, $sortable ? $index : null)
                || $updated;
        }
        //====================================================================//
        // Remove Remaining Images
        foreach ($available as $productImage) {
            $this->removeImage($productImage);
            $updated = true;
        }

        return $updated;
    }

    //====================================================================//
    // PRODUCT IMAGES
    //====================================================================//

    /**
     * Update An Image with Image Field Data: Products & Taxons Images
     *
     * @param ImageInterface    $productImage
     * @param array|ArrayObject $inImage
     *
     * @return bool True is Image was Modified
     */
    public function updateImage(ImageInterface $productImage, $inImage): bool
    {
        //====================================================================//
        // Check if Image Needs to Be Updated
        if ($this->isSearchedImage($productImage, $inImage["md5"])) {
            return false;
        }
        //====================================================================//
        // DownLoad Image from Splash Server
        $newImageFile = Splash::file()->getFile(self::getImageFile($inImage), $inImage["md5"]);
        //====================================================================//
        // File Not Imported => Exit
        if (false == $newImageFile) {
            Splash::log()->war("Image Download Failed => Image Update Skipped");

            return false;
        }
        //====================================================================//
        // Get Images Base Path
        $basePath = $this->configuration->getImagesFolder();
        //====================================================================//
        // If Image Path is NOT Defined
        $imagePath = $productImage->getPath();
        if (empty($imagePath) || !is_file($basePath.$imagePath)) {
            //====================================================================//
            // Generate Image Encoded Path
            $imagePath = $this->generateRandomPath($inImage);
            //====================================================================//
            // Check if folder exists or create it
            self::createPath($basePath.$imagePath);
            //====================================================================//
            // Setup Image Path
            $productImage->setPath($imagePath);
        }
        //====================================================================//
        // Write Image On Folder
        Splash::file()->writeFile($basePath, $imagePath, $newImageFile["md5"], $newImageFile["raw"]);
        //====================================================================//
        // Refresh Liip Image Cache
        $this->cache->remove($imagePath);
        //====================================================================//
        // Setup Image Path
        $productImage->setPath($imagePath);
        Splash::log()->war("New Image Loaded => ".$imagePath);

        return true;
    }

    /**
     * Update An Image with Received Image Item Data
     *
     * @param ProductImageInterface   $productImage
     * @param ProductVariantInterface $variant
     * @param array                   $inImage      Received Images List Item
     * @param null|int                $position     Image Position (Sortable Images Only)
     *
     * @return bool True if Something Changed
     */
    private function updateImageData(
        ProductImageInterface $productImage,
        ProductVariantInterface $variant,
        array $inImage,
        ?int $position
    ): bool {
        //====================================================================//
        // Update Image File Contents & Name
        $updated = $this->updateImage($productImage, $inImage["image"]);
        $updated = $this->updateImageName($productImage, $inImage["image"]) || $updated;
        //====================================================================//
        // Update Image Visibility for this Variant
        $updated = $this->updateVisibility($productImage, $variant, $inImage) || $updated;
        //====================================================================//
        // Update Image Position
        if (null !== $position) {
            $updated = $this->updateImagePosition($productImage, $position) || $updated;
        }

        return $updated;
    }

    /**
     * Update Image Variant Visibility
     *
     * @param ProductImageInterface   $productImage
     * @param ProductVariantInterface $variant
     * @param array                   $inImage
     *
     * @return bool True if Something Changed
     */
    private function updateVisibility(
        ProductImageInterface &$productImage,
        ProductVariantInterface $variant,
        array $inImage
    ): bool {
        //====================================================================//
        // Safety Check
        if (!isset($inImage["visible"])) {
            return false;
        }
        //====================================================================//
        // If Image Is Visible for this Variant
        if (!empty($inImage["visible"]) && !$productImage->hasProductVariant($variant)) {
            $productImage->addProductVariant($variant);

            return true;
        }
        //====================================================================//
        // If Image Is NOT Visible for this Variant
        if (empty($inImage["visible"]) && $productImage->hasProductVariant($variant)) {
            $productImage->removeProductVariant($variant);

            return true;
        }

        return false;
    }

    /**
     * Add An Image to Product
     *
     * @param ProductVariantInterface $variant
     * @param array|ArrayObject       $inImage
     *
     * @throws Exception
     *
     * @return ProductImageInterface
     */
    private function addImage(ProductVariantInterface $variant, $inImage): ProductImageInterface
    {
        //====================================================================//
        // Load Variant Product
        $product = $variant->getProduct();
        if (!$product) {
            throw new Exception("Variant has No Product!");
        }
        //====================================================================//
        // Create a New Product Image
        /** @var ProductImageInterface $productImage */
        $productImage = $this->productImageFactory->createNew();
        $this->productImageManager->persist($productImage);
        //====================================================================//
        // Setup New Product Image
        $productImage->setOwner($product);
        $productImage->setType($this->getImageName($variant, $product, $inImage));
        //====================================================================//
        // Sylius 2.x: Init Image Position (Typed Property, Not Initialized)
        // @phpstan-ignore function.alreadyNarrowedType (Sylius 1.14 images have no position)
        if (method_exists($productImage, "setPosition")) {
            $productImage->setPosition(null);
        }
        //====================================================================//
        // Add to Product Images
        $this->currentImages->add($productImage);

        Splash::log()->war("Image Added to Collection");

        return $productImage;
    }

    /**
     * Remove the Image From Collection
     *
     * @param ProductImageInterface $productImage
     */
    private function removeImage(ProductImageInterface $productImage): void
    {
        //====================================================================//
        // Get Image File Path
        $imgPath = $this->configuration->getImagesFolder().$productImage->getPath();
        if (is_file($imgPath)) {
            //====================================================================//
            // Delete Product Image
            Splash::file()->deleteFile($imgPath, (string) md5_file($imgPath));
        }
        //====================================================================//
        // Remove From Product Images
        $this->currentImages->removeElement($productImage);
        //====================================================================//
        // DeleteProduct Image
        $this->productImageManager->remove($productImage);
        Splash::log()->msg("Image Object Deleted => ".$imgPath);
    }

    /**
     * Verify if is Searched Image
     *
     * @param ImageInterface $productImage Sylius Product or Taxon Image
     * @param string         $inMd5        Expected Image Md5
     *
     * @return bool
     */
    private function isSearchedImage(ImageInterface $productImage, string $inMd5)
    {
        //====================================================================//
        // Build Image FullPath
        $imagePath = $this->configuration->getImagesFolder().$productImage->getPath();
        //====================================================================//
        // Safety Checks
        if (!is_file($imagePath)) {
            return false;
        }

        //====================================================================//
        // If CheckSum are Similar
        return (md5_file($imagePath) == $inMd5);
    }

    /**
     * Check if Sylius Product Images are Sortable (Sylius 2.x)
     *
     * @return bool
     */
    private function isSortable(): bool
    {
        // @phpstan-ignore function.alreadyNarrowedType (Sylius 1.14 images have no position)
        return method_exists(ProductImageInterface::class, "setPosition");
    }

    /**
     * Match Received Images with Existing Images using Files Md5
     *
     * Matched Images are Removed from Available Images List.
     *
     * @param ProductImageInterface[] $available Existing Product Images
     * @param array[]                 $inImages  Received Images
     *
     * @return array<int, ProductImageInterface> Matched Images, Indexed by Received Image Position
     */
    private function matchImages(array &$available, array $inImages): array
    {
        $matched = array();
        foreach ($inImages as $index => $inImage) {
            foreach ($available as $key => $productImage) {
                if ($this->isSearchedImage($productImage, (string) ($inImage["image"]["md5"] ?? ""))) {
                    $matched[$index] = $productImage;
                    unset($available[$key]);

                    break;
                }
            }
        }
        $available = array_values($available);

        return $matched;
    }

    /**
     * Update Image Name (Sylius Image Type) with Image Field Data
     *
     * @param ProductImageInterface $productImage
     * @param array|ArrayObject     $inImage
     *
     * @return bool True if Name was Modified
     */
    private function updateImageName(ProductImageInterface $productImage, $inImage): bool
    {
        $name = (string) ($inImage["name"] ?? "");
        if (empty($name) || ($name == $productImage->getType())) {
            return false;
        }
        $productImage->setType($name);

        return true;
    }

    /**
     * Sort Received Images by Position
     *
     * Stable sort: images without position keep their received order, after positioned ones.
     *
     * @param array[] $inImages Received Images List
     *
     * @return list<array>
     */
    private static function sortByPosition(array $inImages): array
    {
        usort($inImages, static fn (array|ArrayObject $first, array|ArrayObject $second): int => (
            self::getReceivedPosition($first) <=> self::getReceivedPosition($second)
        ));

        return $inImages;
    }

    /**
     * Get Received Image Position for Sorting (Images without Position are Last)
     *
     * @param array|ArrayObject $inImage Received Images List Item
     */
    private static function getReceivedPosition(array|ArrayObject $inImage): int
    {
        $position = $inImage["position"] ?? null;

        return is_numeric($position) ? (int) $position : PHP_INT_MAX;
    }

    /**
     * Get Image Position for Sorting (Images without Position are Last)
     */
    private static function getImagePosition(ProductImageInterface $productImage): int
    {
        // @phpstan-ignore function.alreadyNarrowedType (Sylius 1.14 images have no position)
        if (!method_exists($productImage, "getPosition")) {
            return PHP_INT_MAX;
        }

        return $productImage->getPosition() ?? PHP_INT_MAX;
    }

    /**
     * Update Image Position (Sylius 2.x Sortable Images)
     *
     * @param ProductImageInterface $productImage
     * @param int                   $position
     *
     * @return bool True if Position was Modified
     */
    private function updateImagePosition(ProductImageInterface $productImage, int $position): bool
    {
        // @phpstan-ignore function.alreadyNarrowedType, function.alreadyNarrowedType (Sylius 1.14: no position)
        if (!method_exists($productImage, "getPosition") || !method_exists($productImage, "setPosition")) {
            return false;
        }
        if ($productImage->getPosition() === $position) {
            return false;
        }
        $productImage->setPosition($position);

        return true;
    }

    /**
     * Get New Image Image Name
     *
     * @param ProductVariantInterface $variant
     * @param ProductInterface        $product
     * @param array|ArrayObject       $inImage
     *
     * @return string
     */
    private function getImageName(ProductVariantInterface $variant, ProductInterface $product, $inImage): string
    {
        if (isset($inImage["name"]) && !empty($inImage["name"])) {
            return $inImage["name"];
        }
        if ($variant->getCode()) {
            return $variant->getCode()."-".uniqid();
        }

        return $product->getCode()."-".uniqid();
    }

    /**
     * Generate Image Encoded Path
     *
     * @param array|ArrayObject $inImage
     *
     * @return string
     */
    private function generateRandomPath($inImage): string
    {
        //====================================================================//
        // Get Images Base Path
        $basePath = $this->configuration->getImagesFolder();
        //====================================================================//
        // Get Image File Extension
        $ext = pathinfo(self::getImageFile($inImage), PATHINFO_EXTENSION);
        if (empty($ext) && !empty(pathinfo($inImage["filename"], PATHINFO_EXTENSION))) {
            $ext = pathinfo($inImage["filename"], PATHINFO_EXTENSION);
        }
        //====================================================================//
        // Generate Image Encoded Path
        do {
            // Generate a Unique Hash
            $hash = md5(uniqid((string) mt_rand(), true));
            // Expeand Image Path
            $imagePath = $this->expand($hash.'.'.$ext);
            // Check if File Already Exists
        } while (is_file($basePath.$imagePath));

        return $imagePath;
    }

    /**
     * Ensure Path Exists or Create Tt
     *
     * @param string $path
     */
    private static function createPath(string $path): void
    {
        if (!is_dir(dirname(dirname($path)))) {
            mkdir(dirname(dirname($path)), 0775, true);
        }
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
    }

    /**
     * Expend File Hash to Path
     *
     * @param string $path
     *
     * @return string
     */
    private static function expand(string $path): string
    {
        return sprintf(
            '%s/%s/%s',
            substr($path, 0, 2),
            substr($path, 2, 2),
            substr($path, 4)
        );
    }

    /**
     * Get Splash Image File Identifier
     *
     * Splash Gen 3 encodes it as "path", Gen 2 servers also sent "file".
     *
     * @param array|ArrayObject $inImage
     *
     * @return string
     */
    private static function getImageFile($inImage): string
    {
        return (string) ($inImage["path"] ?? $inImage["file"] ?? "");
    }
}
