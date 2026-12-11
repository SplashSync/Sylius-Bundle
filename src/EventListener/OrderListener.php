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

use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Splash\Bundle\Models\AbstractConnector;
use Splash\Bundle\Services\ConnectorsManager;
use Splash\Core\Client\Splash;
use Splash\Core\Dictionary\SplOperations;
use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Sylius\Component\Core\Model\OrderInterface;
use Symfony\Component\EventDispatcher\GenericEvent;

/**
 * Commit Sylius Orders Changes: Splash Order & Invoice Objects
 *
 * - Draft orders (carts) are not committed, except on CI/CD tests.
 * - Order updates & deletes are also committed on the Invoice, if enabled.
 */
#[AsEntityListener(event: Events::postPersist, entity: '%sylius.model.order.class%')]
#[AsEntityListener(event: Events::postUpdate, entity: '%sylius.model.order.class%')]
#[AsEntityListener(event: Events::preRemove, entity: '%sylius.model.order.class%')]
class OrderListener extends AbstractSyliusListener
{
    /**
     * Service Constructor
     */
    public function __construct(
        ConnectorsManager $manager,
        private readonly ConfigurationManager $configuration,
    ) {
        parent::__construct($manager);
    }

    /**
     * @inheritDoc
     */
    protected static function getClassMap(): array
    {
        return array(OrderInterface::class => "Order");
    }

    /**
     * Detect Object Type, Filter Draft Orders
     *
     * @inheritDoc
     */
    protected function getObjectType(GenericEvent $event): ?string
    {
        $subject = $event->getSubject();
        if (($subject instanceof OrderInterface) && self::isDraft($subject)) {
            return null;
        }

        return parent::getObjectType($event);
    }

    /**
     * Commit Invoice with Order Updates & Deletes, if Enabled
     *
     * @inheritDoc
     */
    protected function getRelatedCommits(object $object, string $action, AbstractConnector $connector): array
    {
        if (!($object instanceof OrderInterface) || !$this->isInvoiceCommitRequired($object, $action)) {
            return array();
        }

        return array("Invoice" => array((string) $object->getId()));
    }

    /**
     * Check if Order is a Draft (Cart): No Commits, except on CI/CD Tests
     */
    private static function isDraft(OrderInterface $order): bool
    {
        if (Splash::isCiCdMode()) {
            return false;
        }

        return OrderInterface::STATE_CART == $order->getState();
    }

    /**
     * Check if Invoice Object Should be Committed Too
     */
    private function isInvoiceCommitRequired(OrderInterface $order, string $action): bool
    {
        //====================================================================//
        // Invoices Enabled & Order Updated or Deleted
        if (!$this->configuration->isInvoicesEnabled() || (SplOperations::CREATE == $action)) {
            return false;
        }

        //====================================================================//
        // Order is Locked
        return !Splash::object("Order")->isLocked((string) $order->getId());
    }
}
