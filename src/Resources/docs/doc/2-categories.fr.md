---
lang: fr
permalink: doc/categories
title: Catégories
description: Comment les taxons Sylius et les catégories des produits sont synchronisés.
updated: 2026-12-12
---

### Gardez votre arbre de catégories à jour

Gérez vos catégories dans votre PIM ou votre ERP : l'objet `Category` crée et met à jour les taxons Sylius, et les
produits suivent. Lecture & écriture.

### Champs des catégories

| Champ | Contenu |
|---|---|
| `code` | Code de la catégorie. Généré depuis le nom s'il n'est pas fourni |
| `name`, `slug`, `description` | Dans chaque langue de votre boutique. Le nom est obligatoire dans la langue par défaut |
| `parent` | Catégorie parente. Vide pour une catégorie racine |
| `position` | Position parmi les sous-catégories du parent |
| `enabled` | Indicateur d'activation |
| `image` | Première image de la catégorie |
| `createdAt`, `updatedAt` | Dates de création & de dernière modification |

- `parent` propose la liste des catégories existantes, avec leur chemin complet (ex. `Category / T-shirts / Men`),
  pour faciliter l'association. La liste est rafraîchie quand Splash recharge les champs de votre serveur.
- Une catégorie ne peut pas être déplacée sous elle-même ni sous l'une de ses sous-catégories : la modification est
  refusée.
- Les positions sont normalisées par Sylius : une position écrite peut être relue avec une autre valeur.
- Un slug manquant est généré depuis le nom.

### Supprimer des catégories

Une catégorie qui a des sous-catégories n'est **jamais supprimée** : la suppression est refusée, pour protéger votre
arbre. Supprimez d'abord ses sous-catégories.

### Catégories des produits

La liste `categories` de l'objet Product lie un produit à ses catégories :

| Champ | Contenu |
|---|---|
| `category` | Lien vers un objet `Category` |
| `code` | Code de la catégorie, lecture seule |
| `name` | Nom de la catégorie dans la langue par défaut, lecture seule |
| `default` | Catégorie principale du produit (taxon principal Sylius) |

- La liste reçue est la liste complète des catégories du produit : celles qui manquent sont retirées.
- Un produit n'est lié qu'une fois à chaque catégorie, et la liste n'a pas d'ordre.
- La catégorie principale est la première catégorie marquée `default`. Quand aucun élément ne porte l'indicateur,
  la catégorie principale n'est pas modifiée.
- Les catégories appartiennent au produit : toutes ses variantes partagent la même liste.
