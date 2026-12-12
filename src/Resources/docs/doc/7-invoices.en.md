---
lang: en
permalink: doc/invoices
title: Invoices
description: How Sylius orders are exposed as invoices for your accounting.
updated: 2026-12-12
---

### Feed your accounting with no effort

Sylius has no invoices of its own: the plugin exposes your orders as Splash invoices, so your accounting software
receives every sale with its payment status. All your sales, from every channel, are consolidated in a single
place.

### Enable or disable invoices

Invoices are enabled by default. Disable them in the [configuration](../start/configure) when your invoices come
from another application (e.g. your ERP): the `Invoice` object is then removed from the connector.

```yaml
splash_sylius_splash:
    features:
        invoices:   false
```

### Invoice content

The `Invoice` object is **read only**: invoices are exported from Sylius, never written by Splash.
An invoice has the same content as its [order](orders): reference, customer, addresses, items, totals and
[payments](payments).

### Invoice status

The invoice status follows the payment of the order:

| Sylius order | Splash invoice status |
|---|---|
| Cart, not checked out | Draft |
| Canceled, or payment canceled | Canceled |
| Paid | Complete |
| Not paid | Payment due |
