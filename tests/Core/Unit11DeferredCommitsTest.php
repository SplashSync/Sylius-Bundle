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

namespace Splash\SyliusSplashPlugin\Tests\Core;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\Assert;
use Splash\Bundle\Services\Doctrine\DeferredCommitsQueue;
use Splash\Core\Components\CommitsManager;
use Splash\Core\Dictionary\SplOperations;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Sylius\Component\Core\Model\ChannelPricingInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Test Splash Commits are Sent after Doctrine Flush & Transactions
 */
class Unit11DeferredCommitsTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * Commit is Sent once the Flush is Done
     */
    public function testCommitIsSentAfterFlush(): void
    {
        $customer = $this->getCustomer();
        CommitsManager::reset();
        //====================================================================//
        // Update Customer
        $customer->setFirstName(uniqid("Splash"));
        $this->getEntityManager()->flush();
        //====================================================================//
        // Commit Sent After Flush
        Assert::assertTrue($this->isCommitted("ThirdParty", (string) $customer->getId()));
    }

    /**
     * Commit Waits for the Outer Transaction
     */
    public function testCommitIsDeferredInTransaction(): void
    {
        $customer = $this->getCustomer();
        $entityManager = $this->getEntityManager();
        CommitsManager::reset();
        //====================================================================//
        // Update Customer inside a Transaction
        $entityManager->beginTransaction();
        $customer->setFirstName(uniqid("Splash"));
        $entityManager->flush();
        //====================================================================//
        // No Commit before the SQL COMMIT
        Assert::assertFalse($this->isCommitted("ThirdParty", (string) $customer->getId()));
        Assert::assertGreaterThan(0, $this->getCommitsQueue()->count());
        $entityManager->commit();
        //====================================================================//
        // Commit Sent when Request is Done
        $this->getCommitsQueue()->onTerminate();
        Assert::assertTrue($this->isCommitted("ThirdParty", (string) $customer->getId()));
    }

    /**
     * Channel Pricing Change is Committed on its Product Variant
     */
    public function testChannelPricingCommitsVariant(): void
    {
        $product = $this->getProduct();
        $variant = $product->getVariants()->first();
        Assert::assertInstanceOf(ProductVariantInterface::class, $variant);
        $channelPricing = $variant->getChannelPricings()->first();
        Assert::assertInstanceOf(ChannelPricingInterface::class, $channelPricing);
        CommitsManager::reset();
        //====================================================================//
        // Update Channel Price
        $channelPricing->setPrice((int) $channelPricing->getPrice() + 1);
        $this->getEntityManager()->flush();
        //====================================================================//
        // Variant Committed
        Assert::assertTrue($this->isCommitted("Product", (string) $variant->getId()));
    }

    /**
     * Product Translation Change is Committed on all Product Variants
     */
    public function testProductTranslationCommitsVariants(): void
    {
        $product = $this->getProduct();
        CommitsManager::reset();
        //====================================================================//
        // Update Product Name
        $product->setName(uniqid("Splash Product "));
        $this->getEntityManager()->flush();
        //====================================================================//
        // All Variants Committed
        Assert::assertNotEmpty($product->getVariants());
        foreach ($product->getVariants() as $variant) {
            Assert::assertTrue($this->isCommitted("Product", (string) $variant->getId()));
        }
    }

    /**
     * Check if an Object Update was Committed in this Session
     */
    private function isCommitted(string $objectType, string $objectId): bool
    {
        foreach (CommitsManager::getSessionCommitted() as $commit) {
            if (($objectType != $commit["type"]) || (SplOperations::UPDATE != $commit["action"])) {
                continue;
            }
            if (in_array($objectId, array_map("strval", (array) $commit["id"]), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get a Sylius Customer
     */
    private function getCustomer(): CustomerInterface
    {
        $repository = $this->getSyliusService("sylius.repository.customer");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        $customer = $repository->findOneBy(array());
        Assert::assertInstanceOf(CustomerInterface::class, $customer);

        return $customer;
    }

    /**
     * Get a Sylius Product with Variants
     */
    private function getProduct(): ProductInterface
    {
        $repository = $this->getSyliusService("sylius.repository.product");
        Assert::assertInstanceOf(ObjectRepository::class, $repository);
        $product = $repository->findOneBy(array());
        Assert::assertInstanceOf(ProductInterface::class, $product);

        return $product;
    }

    /**
     * Get Doctrine Entity Manager
     */
    private function getEntityManager(): EntityManagerInterface
    {
        $entityManager = $this->getSyliusService("doctrine.orm.entity_manager");
        Assert::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    /**
     * Get Php-Bundle Deferred Commits Queue
     */
    private function getCommitsQueue(): DeferredCommitsQueue
    {
        $queue = $this->getSyliusService(DeferredCommitsQueue::class);
        Assert::assertInstanceOf(DeferredCommitsQueue::class, $queue);

        return $queue;
    }
}
