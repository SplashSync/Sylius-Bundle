---
lang: fr
permalink: start/configure
title: Configuration
description: Paramètres principaux du plugin Splash pour Sylius, avec leurs valeurs par défaut.
updated: 2026-12-12
---

### Paramètres principaux

Le plugin fonctionne sans aucune configuration : chaque paramètre ci-dessous a une valeur par défaut. Déclarez
seulement ceux que vous modifiez, dans `config/packages/splash.yaml` :

```yaml
splash_sylius_splash:
    # Canal par défaut : nouveaux produits et prix sans suffixe ("default" = premier canal Sylius)
    default_channel:    default
    # Unités des poids & dimensions de Sylius
    units:
        weights:        kg
        dimensions:     m
    # Fonctionnalités optionnelles
    features:
        invoices:           true        # Exposer les commandes comme factures Splash
        logistic:           true        # Expéditions pilotées par une application logistique
        multi_shipments:    false       # Commandes expédiées en plusieurs colis
```

| Paramètre | Défaut | Rôle | Détails |
|---|---|---|---|
| `default_channel` | `default` | Canal des nouveaux produits, et des prix sans suffixe | [Produits](../doc/products) |
| `units.weights` | `kg` | Unité des poids stockés dans Sylius | [Produits](../doc/products) |
| `units.dimensions` | `m` | Unité des dimensions stockées dans Sylius | [Produits](../doc/products) |
| `features.invoices` | `true` | Les commandes sont aussi exposées comme factures | [Factures](../doc/invoices) |
| `features.logistic` | `true` | Une application logistique renvoie l'avancement des expéditions | [Expéditions](../doc/shipping) |
| `features.multi_shipments` | `false` | Les commandes peuvent être expédiées en plusieurs colis | [Expéditions](../doc/shipping) |
| `payment_methods` | voir détails | Moyens de paiement Sylius traduits en codes Splash | [Paiements](../doc/payments) |
| `payment_gateways` | voir détails | Passerelles de paiement Sylius traduites en codes Splash | [Paiements](../doc/payments) |

La configuration complète, avec toutes les valeurs par défaut, est donnée dans la [configuration de référence](../doc/configuration).

### Connexion à Splash

La connexion à votre serveur Splash se règle dans la section `splash`, voir l'[installation](install).
Deux paramètres optionnels peuvent servir :

```yaml
splash:
    connections:
        sylius:
            # ...
            host:   https://proxy.splashsync.com/ws/soap     # Mode expert : url d'un serveur Splash dédié
    # Informations affichées sur la page de votre serveur dans Splash
    infos:
        company:    My Company Name
        email:      contact@my-company.com
        www:        https://www.my-company.com
```
