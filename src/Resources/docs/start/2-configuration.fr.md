---
lang: fr
permalink: start/configure
title: Configuration
description: Configuration de référence du plugin Splash pour Sylius.
updated: 2026-12-09
translation:
    from:        en
    source_hash: a734e61d
    mode:        llm
---

### Configuration de référence

Voici la configuration de référence du plugin Splash pour Sylius :

```yaml
splash:
    # Your Splash Server ID
    id:                 ThisIsSyliusWsId
    # Your Server Secret Encryption Key
    key:                ThisIsSyliusWsEncryptionKey
    # Expert Mode. Set this url to route to your dedicated server.
    host:               https://www.splashsync.com/ws/soap
    # Server Page Information (Optional)
    infos:
        company:        My Company Name
        address:        Postal Address
        zip:            Address Post Code
        town:           Address Town
        www:            Server Url
        email:          Company Email
        phone:          Company Phone
        logo:           https://public.url.com/path/to/logo.png

splash_sylius_splash:
    # Default channel code: new products & prices without suffix
    # "default" (default value) = first Sylius channel
    default_channel:    default
    # Sylius weights & dimensions units (defaults: kg & m)
    units:
        weights:        kg
        dimensions:     m
    # Optional features (defaults: disabled)
    features:
        invoices:           true
        logistic:           true
        multi_shipments:    false
    # Payment methods mapping: Sylius payment method code => Splash payment method code
    # Default values below: configured entries are merged over them
    payment_methods:
        cash_on_delivery:           COD
        bank_transfer:              ByBankTransferInAdvance
        offline:                    ByBankTransferInAdvance
        paypal:                     PayPal
        paypal_express_checkout:    PayPal
        stripe:                     CreditCard
        stripe_checkout:            CreditCard
    # Payment gateways mapping: Sylius gateway factory => Splash payment method code
    # Used when the payment method code has no mapping. Default values below
    payment_gateways:
        sylius_paypal:              PayPal
        sylius.pay_pal:             PayPal
        paypal_express_checkout:    PayPal
        stripe_checkout:            CreditCard
        stripe_web_elements:        CreditCard
        stripe:                     CreditCard
        mollie:                     CreditCard
        mollie_subscription:        CreditCard
        adyen:                      CreditCard
```
### Modes de paiement

Les paiements des commandes exposent un code de mode de paiement Splash (`method`), déterminé dans cet ordre :

1. à partir du code du mode de paiement Sylius (`payment_methods`) ;
2. sinon à partir de la passerelle du mode de paiement (`payment_gateways`) : PayPal, Stripe, Mollie, Adyen... ;
3. sinon le code du mode de paiement Sylius est envoyé tel quel.

Les deux correspondances ont les valeurs par défaut indiquées ci-dessus. Les entrées configurées sont fusionnées avec elles : ne déclarez que les entrées que vous ajoutez ou modifiez.
La passerelle `offline` n'a pas de correspondance : elle peut aussi bien servir au virement qu'au paiement à la livraison, les modes hors ligne sont donc reconnus par leur code.
Les plateformes de paiement (Mollie, Adyen) proposent plusieurs moyens de paiement : elles sont classées en `CreditCard`.

Codes Splash recommandés : `ByBankTransferInAdvance`, `CheckInAdvance`, `Cash`, `COD`, `ByInvoice`, `DirectDebit`, `CreditCard`, `PayPal`, `AmazonPay`, `ApplePay`, `GoogleCheckout`.
Les valeurs brutes de Sylius sont aussi disponibles sur chaque paiement : code du mode de paiement (`methodCode`) et passerelle (`methodGateway`).

### Fonctionnalités

Comportements optionnels du plugin :

- `invoices` (activé par défaut) : les commandes Sylius sont aussi exposées comme factures Splash. Une fois désactivé,
  l'objet `Invoice` est retiré du connecteur ;
- `logistic` (activé par défaut) : mode logistique. Le statut et les expéditions des commandes sont pilotés par une application logistique (WMS / OMS), connectée via Splash ;
- `multi_shipments` (désactivé par défaut) : une commande peut être expédiée en plusieurs colis, chacun avec son propre contenu.

Ces fonctionnalités remplacent l'ancien paramètre `logistic` de la configuration du connecteur Splash.

| Mode | `logistic` | `multi_shipments` | Numéro de suivi de la première expédition |
|---|---|---|---|
| Standard | `false` | indifférent | Lecture seule |
| Expédition simple | `true` | `false` | **Lecture & écriture** : l'application logistique le renvoie |
| Multi-expéditions | `true` | `true` | Lecture seule : les colis sont gérés dans la liste des expéditions |

Les champs de la première expédition (numéro de suivi, code et nom de la méthode d'expédition) sont toujours disponibles.

Le statut de la commande (`status`) suit la même règle : il n'est **modifiable qu'en mode expédition simple**.
L'application logistique renvoie l'avancement de l'expédition : expédiée (`OrderInTransit` ou `OrderDelivered`)
ou annulée (`OrderCanceled`, n'annule que l'expédition). Un statut vide est ignoré. Dans ce mode, le mode de synchronisation du statut est **écriture préférée** (prefer write).
En mode multi-expéditions, le statut suit les expéditions.

Le connecteur ne déclare le scope **Orders Shop** (`Splash.Scopes.Order.Shop`) qu'en mode expédition simple :
il exige un numéro de suivi et un statut de commande modifiables.
