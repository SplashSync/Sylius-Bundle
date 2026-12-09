---
lang: en
permalink: start/configure
title: Configuration
description: Reference configuration of the Splash Sylius Plugin.
updated: 2026-12-09
---

### Configuration reference

Here is the reference configuration for Splash Sylius Plugin:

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
### Payment methods

Order payments expose a Splash payment method code (`method`), resolved in this order:

1. from the Sylius payment method code (`payment_methods`);
2. else from the payment method gateway (`payment_gateways`): PayPal, Stripe, Mollie, Adyen...;
3. else the Sylius payment method code is sent as is.

Both mappings have the default values shown above. Configured entries are merged over them: only declare the entries you add or change.
The `offline` gateway is not mapped: it may be a bank transfer as well as a cash on delivery, so offline methods are mapped by their code.
Payment platforms (Mollie, Adyen) offer several payment means: they are classified as `CreditCard`.

Recommended Splash codes: `ByBankTransferInAdvance`, `CheckInAdvance`, `Cash`, `COD`, `ByInvoice`, `DirectDebit`, `CreditCard`, `PayPal`, `AmazonPay`, `ApplePay`, `GoogleCheckout`.
Raw Sylius values are also available on each payment: method code (`methodCode`) and gateway (`methodGateway`).

### Features

Optional behaviours of the plugin:

- `invoices` (enabled by default): Sylius orders are also exposed as Splash invoices. When disabled, the `Invoice`
  object is removed from the connector;
- `logistic` (enabled by default): logistic mode. Orders status and shipments are driven by a logistic application (WMS / OMS), connected through Splash;
- `multi_shipments` (disabled by default): an order may be shipped in several parcels, each one with its own contents.

These features replace the former `logistic` parameter of the Splash connector configuration.

| Mode | `logistic` | `multi_shipments` | First shipment tracking number |
|---|---|---|---|
| Standard | `false` | any | Read only |
| Simple shipping | `true` | `false` | **Read & write**: the logistic application sends it back |
| Multi-shipments | `true` | `true` | Read only: parcels are managed in the shipments list |

The first shipment fields (tracking number, shipping method code & name) are always available.

The order status (`status`) follows the same rule: it is **writable in simple shipping mode only**.
The logistic application sends the shipping progress back: shipped (`OrderInTransit` or `OrderDelivered`)
or canceled (`OrderCanceled`, cancels the shipping only). An empty status is ignored. In this mode, the status sync mode is **prefer write**.
In multi-shipments mode, the status follows the shipments.

The connector declares the **Orders Shop** scope (`Splash.Scopes.Order.Shop`) in simple shipping mode only:
it requires a writable tracking number and order status.
