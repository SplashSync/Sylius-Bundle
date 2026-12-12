---
lang: fr
permalink: doc/customers
title: Clients & adresses
description: Comment les clients, groupes de clients et adresses Sylius sont synchronisés.
updated: 2026-12-12
---

### Un seul profil client partout

Les clients créés dans Sylius sont partagés avec votre CRM, votre ERP ou vos autres boutiques, et inversement.
Une fois vos applications connectées, Splash identifie le même client partout et fusionne les profils en une seule
entité : une modification faite n'importe où est synchronisée partout.

### Clients

L'objet `ThirdParty` est le client Sylius. Lecture & écriture.

| Champ | Contenu |
|---|---|
| `email` | Email : identifie le client, obligatoire pour en créer un |
| `firstname`, `lastname` | Prénom et nom |
| `user_id` | Nom complet, marqué avec l'identifiant du client : lecture seule |
| `phoneNumber` | Téléphone |
| `birthday` | Date de naissance |
| `SubscribedToNewsletter` | Abonnement à la newsletter |
| `gender_type` | Civilité : homme ou femme (Sylius n'a pas d'autre genre) |
| `gender` | Libellé de la civilité, lecture seule |
| `createdAt`, `updatedAt` | Dates de création & de dernière modification |

### Groupes de clients

Les groupes de clients Sylius sont partagés dans `customer_categories`, une liste de groupes en ligne :

- les valeurs reçues sont comparées aux groupes existants, par code puis par nom : le premier groupe existant
  devient le groupe du client (un client Sylius n'appartient qu'à un seul groupe) ;
- les groupes ne sont jamais créés : les valeurs inconnues sont ignorées ;
- une liste vide retire le client de son groupe.

Le code et le nom du groupe actuel sont aussi disponibles, en lecture seule (`customer_group`,
`customer_group_name`).

### Adresses

L'objet `Address` est une adresse du carnet d'un client. Lecture & écriture.

| Champ | Contenu |
|---|---|
| `customer` | Lien vers le client (`ThirdParty`), obligatoire |
| `firstname`, `lastname`, `company` | Noms du contact, les deux premiers obligatoires |
| `phoneNumber` | Téléphone |
| `street`, `postcode`, `city` | Adresse postale, obligatoire |
| `countrycode` | Code ISO du pays, obligatoire |
| `provinceName`, `provinceCode` | Nom et code de la région, lecture seule |

Les adresses de facturation et de livraison des commandes ne font pas partie du carnet du client : elles sont
données avec les [commandes](orders).
