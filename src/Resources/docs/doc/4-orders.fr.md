---
lang: fr
permalink: doc/orders
title: Commandes
description: Comment les commandes Sylius sont exportées, avec leurs lignes, totaux et statuts.
updated: 2026-12-12
---

### Vos commandes, dans votre back-office

Chaque commande passée sur votre boutique Sylius est exportée vers votre ERP, votre comptabilité ou votre
logistique, dès que le tunnel de commande est terminé. L'objet `Order` est en lecture seule, sauf les mises à jour
d'expédition du [mode logistique](shipping) : les commandes ne sont jamais créées ni supprimées depuis Splash.

### Champs des commandes

| Champs | Contenu |
|---|---|
| `number` | Référence de la commande |
| `checkoutCompletedAt` | Date de la commande : vide tant que la commande n'est pas validée |
| `customer`, `email` | Lien vers le client (`ThirdParty`) et son email |
| `billingAddress`, `shippingAddress` | Liens vers les adresses de la commande |
| Adresse de livraison | Société, noms, téléphone, rue, code postal, ville, région, pays et note de livraison |
| `notes` | Note du client |
| `price_total`, `price_products`, `price_shipping`, `price_discount` | Totaux, avec leur TVA |
| `currencyCode` | Devise de la commande |
| `channel_code`, `channel_name`, `channel_url` | Canal Sylius de la commande |

### Lignes de commande

La liste `items` donne les lignes de la commande : référence (`sku`) et lien vers le produit (`productId`), nom,
quantité, prix unitaire avec sa TVA, nom de la taxe et remise. `alternateSku` est la référence du produit sans les
ajustements de la ligne.

### Statut des commandes

Le champ `status` réunit les états Sylius de la commande, du paiement et de l'expédition en un seul statut Splash :

| Commande Sylius | Statut Splash |
|---|---|
| Panier, non validé | Brouillon |
| Annulée, ou expédition annulée | Annulée |
| Expédiée | Livrée, même si elle n'est pas encore payée (ex. paiement à la livraison) |
| Non payée | En attente de paiement |
| Payée, non expédiée | En cours de traitement |

Des indicateurs de statut sont aussi disponibles, en lecture seule : `isDraft`, `isCanceled`, `isProcessing`,
`isPaid`, `isValidated` et `isShipped`. Les états bruts de Sylius sont aussi donnés (`orderState`,
`paymentState`, `shippingState`), avec leur libellé tel qu'affiché dans l'administration Sylius.

Le statut de la commande est écrit par votre application logistique en mode expédition simple uniquement : voir
[Expéditions](shipping).

### Paiements & expéditions

- Paiements des commandes et leurs moyens de paiement : voir [Paiements](payments).
- Expéditions, numéros de suivi et expéditions en plusieurs colis : voir [Expéditions](shipping).
- Les commandes en tant que factures, pour votre comptabilité : voir [Factures](invoices).
