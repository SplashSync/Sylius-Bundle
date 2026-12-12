---
lang: en
permalink: doc/customers
title: Customers & addresses
description: How Sylius customers, customer groups and addresses are synchronized.
updated: 2026-12-12
---

### One customer profile everywhere

Customers created in Sylius are shared with your CRM, your ERP or your other stores, and the other way round.
Once your applications connected, Splash identifies the same customer everywhere and merges the profiles into a
single entity: a change made anywhere is synchronized everywhere.

### Customers

The `ThirdParty` object is the Sylius customer. Read & write.

| Field | Content |
|---|---|
| `email` | Email: identifies the customer, required to create one |
| `firstname`, `lastname` | Names |
| `user_id` | Full name, tagged with the customer id: read only |
| `phoneNumber` | Phone |
| `birthday` | Birth date |
| `SubscribedToNewsletter` | Newsletter subscription |
| `gender_type` | Civility: male or female (Sylius has no other gender) |
| `gender` | Civility name, read only |
| `createdAt`, `updatedAt` | Creation & last change dates |

### Customer groups

Sylius customer groups are shared in `customer_categories`, an inline list of groups:

- received values are matched with the existing groups, by code then by name: the first existing group becomes the
  group of the customer (a Sylius customer belongs to one group only);
- groups are never created: unknown values are ignored;
- an empty list removes the customer from its group.

The code and name of the current group are also available, read only (`customer_group`, `customer_group_name`).

### Addresses

The `Address` object is an address of a customer book. Read & write.

| Field | Content |
|---|---|
| `customer` | Link to the customer (`ThirdParty`), required |
| `firstname`, `lastname`, `company` | Contact names, the first two required |
| `phoneNumber` | Phone |
| `street`, `postcode`, `city` | Postal address, required |
| `countrycode` | Country ISO code, required |
| `provinceName`, `provinceCode` | State name and code, read only |

Billing and shipping addresses of orders are not part of the customer book: they are given with the
[orders](orders).
