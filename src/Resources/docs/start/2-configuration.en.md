---
lang: en
permalink: start/configure
title: Configuration
description: Main parameters of the Splash Sylius Plugin, with their default values.
updated: 2026-12-12
---

### Main parameters

The plugin works with no configuration at all: every parameter below has a default value. Declare only the ones
you change, in `config/packages/splash.yaml`:

```yaml
splash_sylius_splash:
    # Default channel: new products and prices without suffix ("default" = first Sylius channel)
    default_channel:    default
    # Units of your Sylius weights & dimensions
    units:
        weights:        kg
        dimensions:     m
    # Optional features
    features:
        invoices:           true        # Expose orders as Splash invoices
        logistic:           true        # Shipping driven by a logistic application
        multi_shipments:    false       # Orders shipped in several parcels
```

| Parameter | Default | Role | Details |
|---|---|---|---|
| `default_channel` | `default` | Channel of new products, and of prices without suffix | [Products](../doc/products) |
| `units.weights` | `kg` | Unit of the weights stored in Sylius | [Products](../doc/products) |
| `units.dimensions` | `m` | Unit of the dimensions stored in Sylius | [Products](../doc/products) |
| `features.invoices` | `true` | Orders are also exposed as invoices | [Invoices](../doc/invoices) |
| `features.logistic` | `true` | A logistic application sends the shipping progress back | [Shipping](../doc/shipping) |
| `features.multi_shipments` | `false` | Orders may be shipped in several parcels | [Shipping](../doc/shipping) |
| `payment_methods` | see details | Sylius payment methods translated to Splash codes | [Payments](../doc/payments) |
| `payment_gateways` | see details | Sylius payment gateways translated to Splash codes | [Payments](../doc/payments) |

The complete configuration, with all default values, is given in the [configuration reference](../doc/configuration).

### Splash connection

The connection to your Splash server is set in the `splash` section, see [installation](install).
Two optional parameters may help:

```yaml
splash:
    connections:
        sylius:
            # ...
            host:   https://proxy.splashsync.com/ws/soap     # Expert mode: url of a dedicated Splash server
    # Information shown on your server page in Splash
    infos:
        company:    My Company Name
        email:      contact@my-company.com
        www:        https://www.my-company.com
```
