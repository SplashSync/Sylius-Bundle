---
lang: fr
permalink: doc/products
title: Produits
description: Comment les produits, variantes, prix, stocks, images et attributs Sylius sont synchronisés.
updated: 2026-12-12
---

### Gérez votre catalogue depuis votre PIM ou votre ERP

L'objet `Product` partage votre catalogue Sylius : créez et mettez à jour vos produits depuis votre PIM ou votre
ERP, et gardez tous vos canaux de vente à jour avec les mêmes noms, prix, photos et stocks. Lecture & écriture.

### Un produit Splash par variante

Chaque produit Splash est une **variante de produit Sylius**, avec les données de son produit parent :

- un produit simple n'a qu'une variante : c'est un seul produit Splash ;
- un produit avec options (taille, couleur...) donne un produit Splash par variante. Les données du produit parent
  (noms, descriptions, attributs, catégories, images) sont partagées par toutes ses variantes.

Le code de la variante (`code`, la référence du produit) identifie le produit : il est unique, et sert à retrouver
un produit existant avant d'en créer un nouveau.

### Créer & supprimer des produits

Un nouveau produit a besoin d'une **référence** (`code`) et d'un **nom** dans la langue par défaut de votre
boutique.

- Les nouveaux produits sont créés sur le [canal par défaut](../start/configure).
- Une nouvelle variante est rattachée à un produit existant quand elle arrive avec la liste des autres variantes de
  ce produit (`variants`). Sinon, un nouveau produit est créé.
- Les options de la variante sont données dans la liste `attributes` : code de l'option, et nom & valeur de
  l'option dans chaque langue. Les options et valeurs manquantes sont créées dans Sylius.
- Supprimer la dernière variante d'un produit supprime le produit.

### Noms & descriptions

Chaque texte existe dans chaque langue de votre boutique : nom sans les options (`name`), nom complet avec les
options (`fullName`, lecture seule), slug (`slug`), description, description courte et méta-description.

### Prix par canal

Chaque canal Sylius a ses propres prix :

| Champ | Canal | Contenu |
|---|---|---|
| `price` | Canal par défaut | Prix de vente |
| `originalPrice` | Canal par défaut | Prix d'origine, affiché barré |
| `price_<canal>` | Autres canaux | Prix de vente, ex. `price_fashion_web` |
| `originalPrice_<canal>` | Autres canaux | Prix d'origine |

Les prix sont échangés avec leur taux de TVA, hors taxes ou TTC selon la configuration de Sylius. Écrire le prix de
vente du canal par défaut sélectionne aussi la catégorie de taxe de la variante : le taux de taxe le plus proche
du canal. La catégorie de taxe et le taux de taxe par défaut du produit sont aussi disponibles, en lecture seule.

### Stocks

Le niveau de stock (`onHand`) est le stock physique de la variante : lecture & écriture, mis à jour en temps réel.
L'indicateur de rupture `outofstock` est en lecture seule.

### Poids & dimensions

Le poids, la hauteur, la largeur et la profondeur sont convertis depuis les unités de vos données Sylius,
kilogrammes et mètres par défaut. Réglez vos propres unités avec les paramètres `units` de la
[configuration](../start/configure).

### Images

Les images du produit sont partagées dans la liste `images` :

- les images reçues sont triées selon leur position ;
- l'image de couverture Sylius est la première image du produit (`cover`, lecture seule) ;
- `visible` indique si une image est affichée pour cette variante : une image de produit peut n'être rattachée qu'à
  certaines variantes.

L'image de couverture est aussi disponible seule (`cover_image` et son url publique, `cover_image_url`).

### Attributs produits

Chaque attribut produit Sylius est un champ de l'objet Product, en lecture & écriture : texte, zone de texte, case à
cocher, entier, décimal, pourcentage, date, date et heure, et liste de choix. Les attributs traduisibles ont un champ
dans chaque langue.

- Les identifiants de champs sont le code de l'attribut préfixé par `attribute_`, ex. `attribute_t_shirt_brand`.
- Leur microdata est le nom de l'attribut dans la langue par défaut (`http://schema.org/Product`, ex.
  `T-shirt brand`) : les attributs s'associent automatiquement aux attributs du même nom de vos autres applications,
  ex. un PIM comme Akeneo.
- Les listes de choix échangent les libellés de leurs choix, dans la langue du champ. Les listes à choix multiples
  sont des listes en ligne.
- Les pourcentages sont donnés tels que stockés par Sylius, en ratios : `0.1` vaut 10 %.
- Les attributs appartiennent au produit : toutes ses variantes partagent les mêmes valeurs.

### Catégories

Les produits sont liés à leurs catégories : voir [Catégories](categories).
