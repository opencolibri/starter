---
title: Orders and customers
description: Invoicing, refunds, EU VAT, one page checkout, minimum order value, terms and wishlist plugins for your Sylius shop.
sidebar:
  order: 6
---

What happens after the checkout, and what customers keep.
Add them with `castor sylius:add <plugin>` and remove them with `castor sylius:remove <plugin>` (see
[Add or remove plugins](index.md)).

| Plugin                 | Description                                                                             | License    |
|------------------------|-----------------------------------------------------------------------------------------|------------|
| eu_vat                 | EU VAT number on addresses, checked with VIES, and the reverse charge rule, by FLUX-SE  | `MIT`      |
| invoicing              | Invoicing plugin for Sylius, by Sylius                                                  | `MIT`      |
| live_one_page_checkout | Checkout on a single page, updated live, enabled per channel, by Sylius                 | `BUSL-1.1` |
| minimum_order_value    | Minimum order value per channel, required to complete the checkout, by bitExpert        | `MIT`      |
| refund                 | Basic refunds functionality for Sylius, by Sylius                                       | `MIT`      |
| terms                  | Terms checkboxes on checkout, registration and contact, and a page per terms, by Setono | `MIT`      |
| wishlist               | Wishlist plugin for Sylius, by Sylius                                                   | `MIT`      |

`minimum_order_value` installs `bitexpert/sylius-minimum-order-value`, from its main branch (`dev-master`) since it
has no release so far: a **Minimum order value** field on the admin channel form (**Configuration > Channels**). An
order whose items total (the products, without shipping and order discounts) is below it cannot be completed: the cart
and the side cart show how much is missing, and the checkout refuses to complete it. It wires its interface and trait
onto the `Channel` entity; the plugin ships no migration: its column is migrated by the one generated on install. A
channel without a value has no minimum. To compute it another way, alias
`BitExpert\SyliusMinimumOrderValuePlugin\Checker\MinimumOrderValueCheckerInterface` to your own checker.
`sylius:remove minimum_order_value` drops the minimum of the channels.

`refund` installs `sylius/refund-plugin`, which Sylius-Standard already requires: refunds and their credit memos (PDF)
from the admin order page. Its contrib recipe imports its config and routes; its admin assets are imported in the admin
entrypoint when it lacks them. The Adyen plugin requires it: `sylius:remove refund` refuses to remove it while `adyen`
is installed. It rolls back from the mapping (its MySQL migration does not skip PostgreSQL), drops the refunds and the
credit memos, and removes the import of its admin assets.

`eu_vat` installs `flux-se/sylius-eu-vat-plugin`: a VAT number field on the addresses (checkout, address book, admin
order), checked against the European Commission VIES service, and the reverse charge rule: a customer of another
member state with a valid VAT number pays no VAT. It wires its interfaces and traits onto the `Channel` and `Address`
entities and runs the migration the plugin ships. Each channel gets a base country, the country of its billing data,
and a European zone, the `EU` zone of the member states, created with the missing member states (disabled) when the
shop has none: change them in the admin channel form (**Configuration > Channels**). The VIES client needs the PHP
`soap` extension, part of the image since this plugin: on an older stack, run `castor docker:build` then `castor up`
first. `sylius:remove eu_vat` drops the VAT numbers and the channel settings, and keeps the `EU` zone and the countries.

`live_one_page_checkout` installs `sylius/live-one-page-checkout-plugin`: the address, shipping, payment and summary of
the checkout on one page, recalculated live (Symfony UX Live Components) as the customer fills it in. Its contrib
recipe registers the bundle, imports its config and routes, and imports its shop assets in `assets/shop/entrypoint.js`;
the install wires its interfaces and traits onto the `Channel` and `Order` entities, runs the migration the plugin ships
(the `one_page_checkout_enabled` column of the channels) and builds the assets. No channel uses it until you tick
**Enable one page checkout** in its admin form (**Configuration > Channels**). A custom order processor of your app
that changes the prices, promotions, shipping or taxes must also be tagged `sylius_live_one_page_checkout.order_processor`,
or the one page checkout does not run it. Every storefront theme styles the page like its checkout steps (see
[One page checkout](../themes/one-page-checkout.md)). `sylius:remove live_one_page_checkout` drops the column, and the
channels go back to the checkout steps.

Unlike the other plugins, it is not open source: its license, the Business Source License 1.1 (`BUSL-1.1`) of Sylius,
allows any non-production use, and production use only while the Sylius telemetry (`sylius/telemetry`, which the
plugin requires) stays enabled, and not to sell a competing offering. Each version becomes MIT four years after its release.
Read its [license](https://github.com/Sylius/LiveOnePageCheckoutPlugin/blob/main/LICENSE) before you deploy it.

`terms` installs `setono/sylius-terms-plugin` 3.x, the one for Sylius 2, still in beta: terms (terms and conditions,
privacy policy...) written in Markdown in the admin (**Configuration > Terms**), each with its own shop page
(`/{_locale}/terms/{slug}`) and a checkbox on the forms it is placed on (checkout complete, registration, contact),
required or optional. Every change of a terms text is kept as a new version. The plugin ships no migration: its tables
are migrated by the one generated on install. No terms exist until you create one, so no checkbox shows before.
`sylius:remove terms` drops the terms, and keeps the images uploaded in their contents (`public/media/terms`).
