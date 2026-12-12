---
lang: fr
permalink: doc/configuration
title: Configuration de référence
description: Configuration de référence complète du plugin Splash pour Sylius.
updated: 2026-12-12
---

Configuration complète du plugin Splash pour Sylius, donnée en exemple avec les valeurs par défaut des paramètres
du plugin. Chaque paramètre est expliqué dans la page de son sujet : [Configuration](../start/configure),
[Produits](products), [Paiements](payments), [Expéditions](shipping) et [Factures](invoices).

```yaml
splash:
    connections:
        sylius:
            # Your Splash Server Name
            name:       My Sylius Store
            # Your Splash Server ID
            id:         ThisIsSyliusWsId
            # Your Server Secret Encryption Key
            key:        ThisIsSyliusWsEncryptionKey
            # Expert Mode. Set this url to route to your dedicated server.
            host:       https://proxy.splashsync.com/ws/soap
    # Server Page Information (Optional)
    infos:
        company:        My Company Name
        address:        Postal Address
        zip:            Address Post Code
        town:           Address Town
        country:        Address Country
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
    # Optional features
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
