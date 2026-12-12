---
lang: en
permalink: doc/payments
title: Payments
description: How order payments are exported, and how Sylius payment methods are translated to Splash codes.
updated: 2026-12-12
---

### Payment methods your ERP understands

Each Sylius store names its payment methods its own way. To be understood by your ERP or accounting software,
order payments are exported with a **standard Splash payment method code**, translated from the Sylius payment
method or its payment gateway.

### Order payments

The `payments` list of the [orders](orders) gives each payment, read only:

| Field | Content |
|---|---|
| `createdAt` | Payment date |
| `id` | Payment number |
| `method` | Splash payment method code |
| `amount`, `currencyCode` | Amount & currency |
| `methodCode` | Sylius payment method code (raw value) |
| `methodGateway` | Sylius payment gateway (raw value) |
| `state` | Sylius payment state |
| `createdDateTime`, `updatedDateTime` | Creation & last change date and time |

### How payment methods are translated

The Splash payment method code (`method`) is resolved in this order:

1. from the Sylius payment method code (`payment_methods` mapping);
2. else from the gateway of the payment method (`payment_gateways` mapping): PayPal, Stripe, Mollie, Adyen...;
3. else the Sylius payment method code is sent as is.

Recommended Splash codes: `ByBankTransferInAdvance`, `CheckInAdvance`, `Cash`, `COD`, `ByInvoice`, `DirectDebit`,
`CreditCard`, `PayPal`, `AmazonPay`, `ApplePay`, `GoogleCheckout`.

### Configure your payment methods

Both mappings come with the default values below. Your entries are merged over them: only declare the methods you
add or change, in `config/packages/splash.yaml`.

```yaml
splash_sylius_splash:
    # Sylius payment method code => Splash payment method code
    payment_methods:
        cash_on_delivery:           COD
        bank_transfer:              ByBankTransferInAdvance
        offline:                    ByBankTransferInAdvance
        paypal:                     PayPal
        paypal_express_checkout:    PayPal
        stripe:                     CreditCard
        stripe_checkout:            CreditCard
    # Sylius gateway factory => Splash payment method code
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

For example, to send your `check` payment method as a check and your `in_store` method as cash:

```yaml
splash_sylius_splash:
    payment_methods:
        check:          CheckInAdvance
        in_store:       Cash
```

- The `offline` gateway is not mapped: it may be a bank transfer as well as a cash on delivery, so offline
  methods are translated by their code.
- Payment platforms (Mollie, Adyen) offer several payment means: they are translated as `CreditCard`.
