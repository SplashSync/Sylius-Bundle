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

namespace Splash\SyliusSplashPlugin\Services\Category;

use ArrayObject;
use Doctrine\ORM\EntityManagerInterface;
use Splash\SyliusSplashPlugin\Services\Product\ImagesManager;
use Sylius\Component\Core\Model\TaxonImageInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Categories Image Manager
 * Read & Write the First Image of Sylius Taxons
 */
class ImageManager
{
    /**
     * Default Type of Taxon Images Created by Splash
     */
    const DEFAULT_TYPE = "main";

    /**
     * Service Constructor
     */
    public function __construct(
        private readonly FactoryInterface $taxonImageFactory,
        private readonly EntityManagerInterface $taxonManager,
        private readonly ImagesManager $imagesManager,
    ) {
    }

    /**
     * Get Taxon First Image Splash Field Data
     *
     * @param TaxonInterface $taxon Sylius Taxon
     */
    public function getImage(TaxonInterface $taxon): ?array
    {
        $image = self::getFirstImage($taxon);

        return $image ? ($this->imagesManager->getImageField($image) ?: null) : null;
    }

    /**
     * Set Taxon First Image: Other Taxon Images are Kept
     *
     * @param TaxonInterface         $taxon   Sylius Taxon
     * @param null|array|ArrayObject $inImage Received Image Field Data
     *
     * @return bool True if Taxon Images were Modified
     */
    public function setImage(TaxonInterface $taxon, array|ArrayObject|null $inImage): bool
    {
        $image = self::getFirstImage($taxon);
        //====================================================================//
        // Empty Image => Remove First Image
        if (empty($inImage) || empty($inImage["md5"])) {
            if (!$image) {
                return false;
            }
            $taxon->removeImage($image);
            $this->taxonManager->remove($image);

            return true;
        }
        //====================================================================//
        // No Image => Create First Image
        $created = false;
        if (!$image) {
            /** @var TaxonImageInterface $image */
            $image = $this->taxonImageFactory->createNew();
            $image->setType(self::DEFAULT_TYPE);
            $taxon->addImage($image);
            $created = true;
        }
        //====================================================================//
        // Update Image File
        $updated = $this->imagesManager->updateImage($image, $inImage);
        //====================================================================//
        // Download Failed => Do Not Keep an Image without File
        if ($created && empty($image->getPath())) {
            $taxon->removeImage($image);

            return false;
        }

        return $created || $updated;
    }

    /**
     * Get Taxon First Image
     *
     * @param TaxonInterface $taxon Sylius Taxon
     */
    private static function getFirstImage(TaxonInterface $taxon): ?TaxonImageInterface
    {
        $image = $taxon->getImages()->first();

        return ($image instanceof TaxonImageInterface) ? $image : null;
    }
}
