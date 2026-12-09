---
lang: fr
permalink: doc/features
title: Synchronisez vos applications avec Sylius
description: Partagez les clients, produits, stocks, commandes et factures Sylius avec toutes vos applications.
updated: 2026-12-09
translation:
    from:        en
    source_hash: ff5cf235
    mode:        human
---

### Sylius, le premier framework de solutions eCommerce sur-mesure

Sylius est une technologie de commerce électronique qui vous donne toute liberté pour créer une expérience client exceptionnelle.
Il s'intègre à vos systèmes existants et garantit une mise sur le marché rapide.

Le plugin Splash pour Sylius donne accès à toutes les données E-Commerce : données Clients, Produits, Commandes & Factures.

#### Sylius - Partagez vos données clés de commerce électronique sur toutes vos applications

Ce module a été conçu pour partager vos informations financières avec toute votre organisation commerciale.

Votre e-shop Sylius basé sur Symfony deviendra l'un de vos "canaux de vente".

En utilisant Splash pour exporter et synchroniser toutes vos informations de vente, vous pouvez accéder à toutes vos ventes en un seul endroit.

#### Synchroniser les stocks de produits Sylius

Les stocks de produits sont critiques pour votre entreprise ! Évitez les erreurs en synchronisant facilement vos stocks sur toutes vos applications.

#### Partagez les attributs de vos produits

Chaque attribut produit Sylius est un champ de l'objet Product, en lecture et en écriture : texte, zone de texte, case à cocher,
entier, décimal, pourcentage, date, date et heure, et liste de choix. Les attributs traduisibles ont un champ par langue.

- L'identifiant du champ est le code de l'attribut préfixé par `attribute_`, par exemple `attribute_t_shirt_brand`.
- La microdata est le nom de l'attribut dans la langue par défaut (`http://schema.org/Product`, par exemple `T-shirt brand`) :
  les attributs se mappent automatiquement avec les attributs de même nom de vos autres applications, par exemple un PIM comme Akeneo.
- Les listes de choix échangent les libellés de leurs choix, dans la langue du champ. Les listes à choix multiples sont des listes en ligne (inline).
- Les pourcentages sont transmis tels que Sylius les stocke, en ratio : `0.1` vaut 10 %.
- Les attributs appartiennent au produit : toutes ses variantes partagent les mêmes valeurs.

#### Fusionnez toutes les données de vos clients

Une fois tous vos modules connectés, utilisez l'Object Linked pour identifier et fusionner tous vos profils clients en une seule entité Splash.
De cette façon, toutes les informations similaires seront partagées et synchronisées n'importe où, du CRM (Ex: Wordpress), ERP (Ex: Dolibarr), à d'autres E-Commerce (Ex: WooCommerce, Prestashop).

#### Consolidez et simplifiez votre analyse financière

Les commandes et les factures seront automatiquement exportées de Sylius vers toutes les autres applications que vous pourrez connecter !

Vos analyses financières sont plus faciles... et sans efforts.
