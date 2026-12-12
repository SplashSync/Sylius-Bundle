---
lang: en
permalink: doc/orders
title: Orders
description: How Sylius orders are exported, with their items, totals and statuses.
updated: 2026-12-12
---

### Your orders, in your back-office

Every order passed on your Sylius store is exported to your ERP, your accounting or your logistics, as soon as the
checkout is completed. The `Order` object is read only, except the shipping updates of the
[logistic mode](shipping): orders are never created nor deleted from Splash.

### Order fields

| Fields | Content |
|---|---|
| `number` | Order reference |
| `checkoutCompletedAt` | Order date: empty until the checkout is completed |
| `customer`, `email` | Link to the customer (`ThirdParty`) and its email |
| `billingAddress`, `shippingAddress` | Links to the order addresses |
| Delivery address | Company, names, phone, street, postcode, city, state, country and shipping note of the delivery |
| `notes` | Customer note |
| `price_total`, `price_products`, `price_shipping`, `price_discount` | Totals, with their VAT |
| `currencyCode` | Order currency |
| `channel_code`, `channel_name`, `channel_url` | Sylius channel of the order |

### Order items

The `items` list gives the lines of the order: product SKU (`sku`) and link to the product (`productId`), name,
quantity, unit price with its VAT, tax name and discount. `alternateSku` is the product SKU without the
adjustments of the line.

### Order status

The `status` field merges the Sylius order, payment and shipping states into a single Splash status:

| Sylius order | Splash status |
|---|---|
| Cart, not checked out | Draft |
| Canceled, or shipping canceled | Canceled |
| Shipped | Delivered, even if not paid yet (e.g. cash on delivery) |
| Not paid | Payment due |
| Paid, not shipped | Processing |

Status flags are also available, read only: `isDraft`, `isCanceled`, `isProcessing`, `isPaid`, `isValidated` and
`isShipped`. The raw Sylius states are given too (`orderState`, `paymentState`, `shippingState`), with their label
as shown in the Sylius admin.

The order status is written by your logistic application in simple shipping mode only: see [Shipping](shipping).

### Payments & shipments

- Order payments and their payment methods: see [Payments](payments).
- Shipments, tracking numbers and multi-parcel shipping: see [Shipping](shipping).
- Orders as invoices, for your accounting: see [Invoices](invoices).
