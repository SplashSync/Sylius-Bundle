---
lang: fr
permalink: doc/invoices
title: Factures
description: Comment les commandes Sylius sont exposées comme factures pour votre comptabilité.
updated: 2026-12-12
---

### Alimentez votre comptabilité sans effort

Sylius n'a pas de factures à proprement parler : le plugin expose vos commandes comme factures Splash, et votre
logiciel comptable reçoit chaque vente avec son statut de paiement. Toutes vos ventes, de tous vos canaux, sont
réunies en un seul endroit.

### Activer ou désactiver les factures

Les factures sont activées par défaut. Désactivez-les dans la [configuration](../start/configure) quand vos factures
viennent d'une autre application (ex. votre ERP) : l'objet `Invoice` est alors retiré du connecteur.

```yaml
splash_sylius_splash:
    features:
        invoices:   false
```

### Contenu des factures

L'objet `Invoice` est en **lecture seule** : les factures sont exportées depuis Sylius, jamais écrites par Splash.
Une facture a le même contenu que sa [commande](orders) : référence, client, adresses, lignes, totaux et
[paiements](payments).

### Statut des factures

Le statut de la facture suit le paiement de la commande :

| Commande Sylius | Statut de la facture Splash |
|---|---|
| Panier, non validé | Brouillon |
| Annulée, ou paiement annulé | Annulée |
| Payée | Payée |
| Non payée | En attente de paiement |
