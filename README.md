# Sylius-Bundle
Splash Bundle for Sylius E-Commerce Solution


[![N|Solid](https://github.com/SplashSync/Php-Core/blob/master/Resources/img/fake-image2.jpg)](http://www.splashsync.com)
# Splash Sync Bundle for Sylius E-Commerce
Splash Bundle for Sylius E-Commerce Solution

This module implement Splash Sync connector for Sylius, the E-Commerce Solution for Symfony Framework. 
It provides access to multiples Objects for automated synchronization through Splash Sync dedicated protocol.

[![Latest Stable Version](https://poser.pugx.org/splash/sylius-bundle/v/stable)](https://packagist.org/packages/splash/sylius-splash-plugin)
[![Total Downloads](https://poser.pugx.org/splash/sylius-bundle/downloads)](https://packagist.org/packages/splash/sylius-splash-plugin)
[![License](https://poser.pugx.org/splash/sylius-bundle/license)](https://packagist.org/packages/splash/sylius-splash-plugin)

## Installation

```bash
composer require splash/sylius-splash-plugin:^3.0
```

Then add the Splash routes, and connect the plugin to your Splash server in `config/packages/splash.yaml`:

```yaml
splash:
    connections:
        sylius:
            name:   My Sylius Store                 # Name of your server
            id:     ThisIsSyliusWsId                # Your Splash server identifier
            key:    ThisIsSyliusWsEncryptionKey     # Your Splash server encryption key
```

Complete steps in the [installation guide](src/Resources/docs/start/1-install.en.md).

## Requirements

| | Version 3.x | Version 2.x | Version 1.x |
|---|---|---|---|
| Sylius | 1.14, 2.0 to 2.3 | 1.9 to 1.14 | 1.4 and above |
| PHP | 8.1 and above | 7.4 to 8.2 | 7.2 and above |

An active Splash Sync account is required.

## Documentation

Installation, configuration and synchronized data: see the [Sylius Bundle Docs](https://splashsync.github.io/Sylius-Bundle/).

## Contributing

Any Pull requests are welcome! 

This module is part of [SplashSync](http://www.splashsync.com) project.