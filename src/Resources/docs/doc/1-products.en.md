---
lang: en
permalink: doc/products
title: Products
description: How Sylius products, variants, prices, stocks, images and attributes are synchronized.
updated: 2026-12-12
---

### Manage your catalog from your PIM or ERP

The `Product` object shares your Sylius catalog: create and update your products from your PIM or ERP, and keep
every sales channel up to date with the same names, prices, photos and stocks. Read & write.

### One Splash product per variant

Each Splash product is a **Sylius product variant**, with the data of its parent product:

- a simple product has a single variant: it is a single Splash product;
- a product with options (size, color...) gives one Splash product per variant. Data of the parent product (names,
  descriptions, attributes, categories, images) is shared by all its variants.

The variant code (`code`, the product SKU) identifies the product: it is unique, and used to find an existing
product before creating a new one.

### Create & delete products

A new product needs a **SKU** (`code`) and a **name** in the default language of your store.

- New products are created on the [default channel](../start/configure).
- A new variant is attached to an existing product when it comes with the list of the other variants of this
  product (`variants`). Otherwise, a new product is created.
- Variant options are given in the `attributes` list: option code, and option name & value in each language.
  Missing options and values are created in Sylius.
- Deleting the last variant of a product deletes the product.

### Names & descriptions

Every text exists in each language of your store: name without options (`name`), full name with options
(`fullName`, read only), slug (`slug`), description, short description and meta description.

### Prices for each channel

Each Sylius channel has its own prices:

| Field | Channel | Content |
|---|---|---|
| `price` | Default channel | Selling price |
| `originalPrice` | Default channel | Original price, shown struck through |
| `price_<channel>` | Other channels | Selling price, e.g. `price_fashion_web` |
| `originalPrice_<channel>` | Other channels | Original price |

Prices are exchanged with their VAT rate, tax excluded or included as configured in Sylius. Writing the selling
price of the default channel also selects the tax category of the variant: the closest tax rate of the channel.
The tax category and default tax rate of the product are also available, read only.

### Stocks

The stock level (`onHand`) is the physical stock of the variant: read & write, updated in real time.
The `outofstock` flag is read only.

### Weights & dimensions

Weight, height, width and depth are converted from the units of your Sylius data, kilograms and meters by default.
Set your own units with the `units` [configuration](../start/configure) parameters.

### Images

Product images are shared in the `images` list:

- received images are sorted by their position;
- the Sylius cover is the first image of the product (`cover`, read only);
- `visible` tells if an image is shown for this variant: a product image may be attached to some variants only.

The cover image is also available alone (`cover_image` and its public url, `cover_image_url`).

### Product attributes

Every Sylius product attribute is a field of the Product object, read & write: text, textarea, checkbox, integer,
float, percent, date, datetime and select. Translatable attributes have a field in each language.

- Field ids are the attribute code with the `attribute_` prefix, e.g. `attribute_t_shirt_brand`.
- Their microdata is the attribute name in the default language (`http://schema.org/Product`, e.g.
  `T-shirt brand`): attributes map automatically with the attributes of the same name in your other
  applications, e.g. a PIM like Akeneo.
- Select attributes exchange the labels of their choices, in the field language. Multiple selects are inline lists.
- Percent attributes are given as stored by Sylius, as ratios: `0.1` is 10%.
- Attributes belong to the product: all its variants share the same values.

### Categories

Products are linked to their categories: see [Categories](categories).
