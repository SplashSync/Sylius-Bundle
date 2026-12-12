---
lang: fr
permalink: start/install
title: Installation
description: Installez le plugin Splash pour Sylius avec Composer et connectez-le à votre compte Splash.
updated: 2026-12-12
---

### Prérequis

- Sylius 1.14 ou 2.x, PHP 8.1+ (voir la [compatibilité](../overview) pour les versions précédentes) ;
- un compte Splash Sync actif.

### Installer via Composer

Téléchargez le plugin et ses dépendances avec Composer :

```bash
composer require splash/sylius-splash-plugin:^3.0
```

Avec Symfony Flex, les bundles sont enregistrés automatiquement. Sinon, ajoutez-les à `config/bundles.php` :

```php
return [
    // ...
    Splash\Bundle\SplashBundle::class                          => ['all' => true],
    Splash\Catalog\SplashCatalogBundle::class                  => ['all' => true],
    Splash\SyliusSplashPlugin\SplashSyliusSplashPlugin::class  => ['all' => true],
];
```

Installez ensuite les ressources publiques des bundles (logo de votre serveur Sylius sur Splash) :

```bash
php bin/console assets:install public
```

### Ajouter les routes Splash

Créez `config/routes/splash.yaml` :

```yaml
splash_ws:
    resource:   "@SplashBundle/Resources/config/routing.php"
    prefix:     /ws
```

### Créer votre serveur sur Splash

Dans votre espace Splash, allez dans **My Servers**, cliquez sur **New Server** et notez son identifiant et
sa clé de chiffrement.

![Nouveau serveur sur Splash](../assets/img/splash-new-server.png "Nouveau serveur")

### Connecter le plugin

Créez `config/packages/splash.yaml` avec les clés de votre serveur :

```yaml
splash:
    connections:
        sylius:
            name:   Ma boutique Sylius              # Nom de votre serveur
            id:     ThisIsSyliusWsId                # Identifiant de votre serveur Splash
            key:    ThisIsSyliusWsEncryptionKey     # Clé de chiffrement de votre serveur Splash
```

C'est tout ce dont le plugin a besoin pour fonctionner : tous les autres paramètres ont une valeur par défaut.
Passez-les en revue dans la page [configuration](configure).

### Tester et déclarer votre serveur

Ouvrez `https://my.webshop.com/ws/splash-test` dans votre navigateur : cette page d'auto-test vérifie votre
configuration et déclare votre serveur sur Splash.

![Page d'auto-test du serveur Splash](../assets/img/screenshot_1.png "Auto-test du serveur")

Une fois votre serveur connecté, choisissez les objets à synchroniser et associez leurs champs depuis votre compte
Splash.

### Données partagées avec Splash

Le plugin communique uniquement avec les serveurs Splash Sync, par une connexion chiffrée et signée avec les clés de
votre serveur. Il partage les données de vos clients, adresses, produits, catégories, commandes et factures, pour les
seuls champs associés dans votre compte Splash, afin de les synchroniser avec les applications que vous avez
connectées. Il n'envoie rien à aucun autre service.
