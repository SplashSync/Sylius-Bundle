---
lang: en
permalink: doc/categories
title: Categories
description: How Sylius taxons and products categories are synchronized.
updated: 2026-12-12
---

### Keep your categories tree up to date

Manage your categories in your PIM or ERP: the `Category` object creates and updates the Sylius taxons, and the
products follow. Read & write.

### Category fields

| Field | Content |
|---|---|
| `code` | Category code. Generated from the name when not given |
| `name`, `slug`, `description` | In each language of your store. The name is required in the default language |
| `parent` | Parent category. Empty for a root category |
| `position` | Position among the sub-categories of the parent |
| `enabled` | Enabled flag |
| `image` | First image of the category |
| `createdAt`, `updatedAt` | Creation & last change dates |

- `parent` lists the existing categories, with their full path (e.g. `Category / T-shirts / Men`), so it is easy
  to map. The list is refreshed when Splash reloads the fields of your server.
- A category cannot be moved under itself or under one of its sub-categories: the change is refused.
- Positions are normalized by Sylius: a written position may be read back with another value.
- A missing slug is generated from the name.

### Delete categories

A category with sub-categories is **never deleted**: the deletion is refused, to protect your tree. Delete its
sub-categories first.

### Products categories

The `categories` list of the Product object links a product to its categories:

| Field | Content |
|---|---|
| `category` | Link to a `Category` object |
| `code` | Category code, read only |
| `name` | Category name in the default language, read only |
| `default` | Main category of the product (Sylius main taxon) |

- The received list is the complete list of the product categories: missing ones are removed.
- A product is linked only once to each category, and the list has no order.
- The main category is the first category flagged as `default`. When no item carries the flag, the main category
  is not changed.
- Categories belong to the product: all its variants share the same list.
