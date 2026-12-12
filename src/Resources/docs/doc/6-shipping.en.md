---
lang: en
permalink: doc/shipping
title: Shipping & logistics
description: How shipments are exported, and how a logistic application drives the shipping of Sylius orders.
updated: 2026-12-12
---

### Let your logistics drive the shipping

Connect your WMS or OMS: orders are sent to your warehouse as soon as they are passed, and the shipping progress
comes back to Sylius. Tracking numbers are shown to your customers without any manual entry.

### Shipping modes

Two features of the [configuration](../start/configure) select how shipments are managed:

```yaml
splash_sylius_splash:
    features:
        logistic:           true        # Default: true
        multi_shipments:    false       # Default: false
```

| Mode | `logistic` | `multi_shipments` | Tracking number & order status |
|---|---|---|---|
| Standard | `false` | any | Read only: Sylius manages the shipping |
| Simple shipping | `true` | `false` | **Read & write**: the logistic application sends them back |
| Multi-shipments | `true` | `true` | Read only: parcels are given in the shipments list |

### Simple shipping mode

One shipment per order, driven by your logistic application:

- it writes the **tracking number** of the order shipment;
- it writes the **order status**, to send the shipping progress back: shipped (`OrderInTransit` or
  `OrderDelivered`) or canceled (`OrderCanceled`, cancels the shipping only).

An empty status is ignored, and draft or canceled orders are never updated. In this mode, the status sync mode is
**prefer write**, and the connector declares the **Orders Shop** scope (`Splash.Scopes.Order.Shop`): it requires
a writable tracking number and order status.

### Multi-shipments mode

An order may be shipped in several parcels, each one with its own contents. Shipments are read from the
`shipments` list, and the order status follows them.

### Shipping fields

The first shipment of the order is always available, on the order itself:

| Field | Content |
|---|---|
| `tracking_number` | Tracking number: writable in simple shipping mode only |
| `carrier_code`, `carrier_name` | Shipping method code & name |

The `shipments` list gives every shipment of the order, read only:

| Field | Content |
|---|---|
| `id` | Shipment id |
| `code`, `name` | Shipping method code & name |
| `status` | Splash shipment status |
| `state` | Sylius shipment state (raw value) |
| `tracking` | Tracking number |
| `contents` | Parcel contents: products & quantities |
