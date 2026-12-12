---
lang: fr
permalink: doc/shipping
title: Expéditions & logistique
description: Comment les expéditions sont exportées, et comment une application logistique pilote l'expédition des commandes Sylius.
updated: 2026-12-12
---

### Laissez votre logistique piloter les expéditions

Connectez votre WMS ou votre OMS : les commandes sont envoyées à votre entrepôt dès leur validation, et
l'avancement de l'expédition revient dans Sylius. Les numéros de suivi sont affichés à vos clients sans aucune
saisie manuelle.

### Modes d'expédition

Deux fonctionnalités de la [configuration](../start/configure) choisissent la gestion des expéditions :

```yaml
splash_sylius_splash:
    features:
        logistic:           true        # Défaut : true
        multi_shipments:    false       # Défaut : false
```

| Mode | `logistic` | `multi_shipments` | Numéro de suivi & statut de la commande |
|---|---|---|---|
| Standard | `false` | indifférent | Lecture seule : Sylius gère l'expédition |
| Expédition simple | `true` | `false` | **Lecture & écriture** : l'application logistique les renvoie |
| Multi-expéditions | `true` | `true` | Lecture seule : les colis sont donnés dans la liste des expéditions |

### Mode expédition simple

Une expédition par commande, pilotée par votre application logistique :

- elle écrit le **numéro de suivi** de l'expédition de la commande ;
- elle écrit le **statut de la commande**, pour renvoyer l'avancement de l'expédition : expédiée
  (`OrderInTransit` ou `OrderDelivered`) ou annulée (`OrderCanceled`, n'annule que l'expédition).

Un statut vide est ignoré, et les commandes en brouillon ou annulées ne sont jamais modifiées. Dans ce mode, le mode
de synchronisation du statut est **écriture prioritaire**, et le connecteur déclare le scope **Orders Shop**
(`Splash.Scopes.Order.Shop`) : il demande un numéro de suivi et un statut de commande modifiables.

### Mode multi-expéditions

Une commande peut être expédiée en plusieurs colis, chacun avec son propre contenu. Les expéditions sont lues dans
la liste `shipments`, et le statut de la commande les suit.

### Champs d'expédition

La première expédition de la commande est toujours disponible, sur la commande elle-même :

| Champ | Contenu |
|---|---|
| `tracking_number` | Numéro de suivi : modifiable en mode expédition simple uniquement |
| `carrier_code`, `carrier_name` | Code & nom de la méthode de livraison |

La liste `shipments` donne chaque expédition de la commande, en lecture seule :

| Champ | Contenu |
|---|---|
| `id` | Identifiant de l'expédition |
| `code`, `name` | Code & nom de la méthode de livraison |
| `status` | Statut Splash de l'expédition |
| `state` | État Sylius de l'expédition (valeur brute) |
| `tracking` | Numéro de suivi |
| `contents` | Contenu du colis : produits & quantités |
