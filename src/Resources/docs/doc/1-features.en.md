---
lang: en
permalink: doc/features
title: Synchronize your apps with Sylius
description: Share Sylius customers, products, stocks, orders and invoices with all your applications.
updated: 2026-12-09
---

### Sylius, The first framework for tailored eCommerce solutions

Sylius is an eCommerce technology that gives you full freedom to create an exceptional customer experience. It integrates with your existing systems and guarantees fast time to market.

Splash Plugin for Sylius provide access to all E-Commerce data : Customers, Products, Orders & Invoices Data.

#### Sylius - Share your key E-Commerce data across all your apps

This module was designed to share your financial information with all your business organization.

Your Symfony based Sylius e-shop will become one of your "sales channels".

By using Splash for exporting and synchronizing all your sales information, you can access all you sales in a single place.

#### Synchronize Sylius Products Stocks

Products stocks are critical for your business! Avoid errors by synchronizing your stocks easily across all your applications.

#### Share your products attributes

Every Sylius product attribute is a field of the Product object, read & write: text, textarea, checkbox, integer, float,
percent, date, datetime and select. Translatable attributes have a field in each language.

- Field ids are the attribute code with the `attribute_` prefix, e.g. `attribute_t_shirt_brand`.
- Microdata is the attribute name in the default language (`http://schema.org/Product`, e.g. `T-shirt brand`):
  attributes map automatically with the same name attributes of your other applications, e.g. a PIM like Akeneo.
- Select attributes exchange their choices labels, in the field language. Multiple selects are inline lists.
- Percent attributes are given as stored by Sylius, as ratios: `0.1` is 10%.
- Attributes belong to the product: all its variants share the same values.

#### Merge all your customers data

Once all your modules connected, use the Object Linked to identify and merge all your customers profiles into a single Splash entity.
This way, all similar information will be shared and synchronized anywhere, from CRM (i.e. Wordpress), ERP (i.e. Dolibarr), to other E-Commerce (i.e. WooCommerce, Prestashop).

#### Consolidate & Simplify your Financial Analytic

Orders and invoices will be automatically exported from Sylius to any other applications you may connect!

Your financial analytics is easier... and with no efforts.
