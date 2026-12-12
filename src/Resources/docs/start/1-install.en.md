---
lang: en
permalink: start/install
title: Installation
description: Install the Splash Sylius Plugin with Composer and connect it to your Splash account.
updated: 2026-12-12
---

### Requirements

- Sylius 1.14 or 2.x, PHP 8.1+ (see [compatibility](../overview) for previous versions);
- an active Splash Sync account.

### Install via Composer

Download the plugin and its dependencies with Composer:

```bash
composer require splash/sylius-splash-plugin:^3.0
```

With Symfony Flex, the bundles are registered automatically. Otherwise, add them to `config/bundles.php`:

```php
return [
    // ...
    Splash\Bundle\SplashBundle::class                          => ['all' => true],
    Splash\Catalog\SplashCatalogBundle::class                  => ['all' => true],
    Splash\SyliusSplashPlugin\SplashSyliusSplashPlugin::class  => ['all' => true],
];
```

Then install the bundles public assets (logo of your Sylius server on Splash):

```bash
php bin/console assets:install public
```

### Add Splash routes

Create `config/routes/splash.yaml`:

```yaml
splash_ws:
    resource:   "@SplashBundle/Resources/config/routing.php"
    prefix:     /ws
```

### Create your server on Splash

On your Splash workspace, go to **My Servers**, click **New Server** and note its identifier and encryption key.

![New server on Splash](../assets/img/splash-new-server.png "New server")

### Connect the plugin

Create `config/packages/splash.yaml` with the keys of your server:

```yaml
splash:
    connections:
        sylius:
            name:   My Sylius Store                 # Name of your server
            id:     ThisIsSyliusWsId                # Your Splash server identifier
            key:    ThisIsSyliusWsEncryptionKey     # Your Splash server encryption key
```

This is all the plugin needs to work: every other parameter has a default value. Review them in the
[configuration](configure) page.

### Test & declare your server

Open `https://my.webshop.com/ws/splash-test` in your web browser: this self-test page checks your configuration and
declares your server on Splash.

![Splash server self-test page](../assets/img/screenshot_1.png "Server self-test")

Once your server is connected, choose the objects to synchronize and map their fields from your Splash account.

### Data shared with Splash

The plugin communicates with the Splash Sync servers only, through an encrypted connection signed with the keys of
your server. It shares the data of your customers, addresses, products, categories, orders and invoices, for the
fields mapped in your Splash account only, to synchronize them with the applications you connected.
It sends nothing to any other service.
