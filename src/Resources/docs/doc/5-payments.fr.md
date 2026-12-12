---
lang: fr
permalink: doc/payments
title: Paiements
description: Comment les paiements des commandes sont exportés, et comment les moyens de paiement Sylius sont traduits en codes Splash.
updated: 2026-12-12
---

### Des moyens de paiement compris par votre ERP

Chaque boutique Sylius nomme ses moyens de paiement à sa façon. Pour être compris par votre ERP ou votre logiciel
comptable, les paiements des commandes sont exportés avec un **code de moyen de paiement Splash standard**, traduit
depuis le moyen de paiement Sylius ou sa passerelle de paiement.

### Paiements des commandes

La liste `payments` des [commandes](orders) donne chaque paiement, en lecture seule :

| Champ | Contenu |
|---|---|
| `createdAt` | Date du paiement |
| `id` | Numéro du paiement |
| `method` | Code du moyen de paiement Splash |
| `amount`, `currencyCode` | Montant & devise |
| `methodCode` | Code du moyen de paiement Sylius (valeur brute) |
| `methodGateway` | Passerelle de paiement Sylius (valeur brute) |
| `state` | État du paiement Sylius |
| `createdDateTime`, `updatedDateTime` | Date et heure de création & de dernière modification |

### Comment les moyens de paiement sont traduits

Le code du moyen de paiement Splash (`method`) est déterminé dans cet ordre :

1. depuis le code du moyen de paiement Sylius (correspondance `payment_methods`) ;
2. sinon depuis la passerelle du moyen de paiement (correspondance `payment_gateways`) : PayPal, Stripe, Mollie,
   Adyen... ;
3. sinon le code du moyen de paiement Sylius est envoyé tel quel.

Codes Splash recommandés : `ByBankTransferInAdvance`, `CheckInAdvance`, `Cash`, `COD`, `ByInvoice`, `DirectDebit`,
`CreditCard`, `PayPal`, `AmazonPay`, `ApplePay`, `GoogleCheckout`.

### Configurer vos moyens de paiement

Les deux correspondances ont les valeurs par défaut ci-dessous. Vos entrées sont fusionnées par-dessus : déclarez
seulement les moyens de paiement que vous ajoutez ou modifiez, dans `config/packages/splash.yaml`.

```yaml
splash_sylius_splash:
    # Code du moyen de paiement Sylius => code du moyen de paiement Splash
    payment_methods:
        cash_on_delivery:           COD
        bank_transfer:              ByBankTransferInAdvance
        offline:                    ByBankTransferInAdvance
        paypal:                     PayPal
        paypal_express_checkout:    PayPal
        stripe:                     CreditCard
        stripe_checkout:            CreditCard
    # Passerelle de paiement Sylius => code du moyen de paiement Splash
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

Par exemple, pour envoyer votre moyen de paiement `check` comme un chèque et votre moyen `in_store` comme des
espèces :

```yaml
splash_sylius_splash:
    payment_methods:
        check:          CheckInAdvance
        in_store:       Cash
```

- La passerelle `offline` n'a pas de correspondance : elle peut aussi bien être un virement qu'un paiement à la
  livraison, les moyens de paiement hors ligne sont donc traduits par leur code.
- Les plateformes de paiement (Mollie, Adyen) proposent plusieurs moyens de paiement : elles sont traduites en
  `CreditCard`.
