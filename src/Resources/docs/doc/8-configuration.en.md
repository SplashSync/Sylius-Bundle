---
lang: en
permalink: doc/configuration
title: Configuration reference
description: Complete reference configuration of the Splash Sylius Plugin.
updated: 2026-12-12
---

Complete configuration of the Splash Sylius Plugin, given as an example with the default values of the plugin
parameters. Every parameter is explained in the page of its topic: [Configuration](../start/configure),
[Products](products), [Payments](payments), [Shipping](shipping) and [Invoices](invoices).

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
