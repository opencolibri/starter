---
title: Add or remove plugins
description: Install or uninstall Sylius plugins with a single command.
sidebar:
  order: 1
---

Install or uninstall Sylius plugins with simple commands. Provided by `opencolibri/starter-plugins`.

## Add plugins

A single command to add all the Sylius plugins you need (`sylius:add` is an alias of `sylius:plugin:add`):

```bash
castor sylius:add cms invoicing refund
```

![Adding multiple Sylius plugins with the sylius add command](../images/sylius-add-plugins.svg)

The plugins come by category, the ones the [dev-kit](../dev-kit/index.md) **Plugins** page groups and filters them by.
Their descriptions are the ones displayed next to each plugin in the interactive prompt, and end with the vendor
of the plugin, to credit its authors. The **License** column of each category page gives the license of each plugin,
also shown in brackets in the interactive prompt and next to the plugin in the dev-kit: check it before you deploy a
plugin, a source-available license (`BUSL-1.1`) restricts its production use.

| Category                                   | Plugins                                                                                                         |
|--------------------------------------------|-----------------------------------------------------------------------------------------------------------------|
| [Payment gateways](payment.md)             | `adyen`, `mollie`, `paypal`, `stripe`                                                                           |
| [Security and privacy](security.md)        | `2fa`, `altcha`, `gdpr`, `recaptcha`                                                                            |
| [Catalog and content](catalog.md)          | `cms`, `media`, `product_bundle`, `product_document`, `seo`, `sitemap`, `tier_pricing`                          |
| [Shipping](shipping.md)                    | `chronopost`, `mondial_relay`, `mondial_relay_labels`, `pickup_point`, `shipping_export`, `table_rate_shipping` |
| [Orders and customers](orders.md)          | `eu_vat`, `invoicing`, `live_one_page_checkout`, `minimum_order_value`, `refund`, `terms`, `wishlist`           |
| [Developer tools](developer-tools.md)      | `ai_dev_tools`, `bugsnag`                                                                                       |

### Choosing the plugins interactively

Without arguments, `sylius:add` lists every plugin with the installed ones already checked. Check the plugins you
want: the new ones are installed. Uncheck an installed plugin to remove it: the command lists the unchecked plugins and
asks before removing them, since their data is dropped. Plugins that are not installed are never removed, and plugins
given on the command line are only added.

To declare the exact set of plugins of a shop instead, use the [dev-kit](../dev-kit/index.md): `castor dev-kit:apply`
only adds and removes what differs.

### Plugin dependencies

Some plugins require others: `adyen` requires `refund`. Adding a plugin installs the plugins it requires first, unless
the shop has them already:

```bash
castor sylius:add adyen    # installs refund, then adyen
```

A plugin cannot be removed while an installed plugin requires it: `castor sylius:remove refund` removes nothing while
`adyen` is installed, and gives the command that removes them together. Given together, the plugins that require others
are removed first, whatever their order on the command line. Removing a plugin keeps the plugins it requires: remove
them too if no plugin needs them anymore. In the interactive prompt, a plugin you uncheck is kept when a checked plugin
requires it.

## Remove plugins

A single command to remove the Sylius plugins you do not need anymore (`sylius:remove` is an alias of
`sylius:plugin:remove`):

```bash
castor sylius:remove invoicing cms
```

![Removing multiple Sylius plugins with the sylius remove command](../images/sylius-remove-plugins.svg)

| Plugin                 | Description                                                                      | License    |
|------------------------|----------------------------------------------------------------------------------|------------|
| 2fa                    | Remove two-factor authentication from admin and shop users, by bitExpert         | `MIT`      |
| adyen                  | Adyen payment gateway (cards, Apple Pay, Google Pay...), by Sylius               | `MIT`      |
| ai_dev_tools           | Dev-only AI tooling for Sylius, by Sylius                                        | `MIT`      |
| altcha                 | Remove ALTCHA from customer registration, by tito10047                           | `MIT`      |
| api                    | Sylius API and its test tooling, by Sylius                                       | `MIT`      |
| bugsnag                | Official BugSnag notifier for Symfony applications, by Bugsnag                   | `MIT`      |
| chronopost             | Remove the Chronopost relay points and shipping gateways, by Studio Waaz         | `MIT`      |
| cms                    | CMS plugin for Sylius applications, by Sylius                                    | `MIT`      |
| eu_vat                 | Remove the EU VAT plugin and the VAT numbers, by FLUX-SE                         | `MIT`      |
| gdpr                   | GDPR plugin for Sylius, by Synolia                                               | `EUPL-1.2` |
| invoicing              | Invoicing plugin for Sylius, by Sylius                                           | `MIT`      |
| live_one_page_checkout | Remove the one page checkout, back to the checkout steps, by Sylius              | `BUSL-1.1` |
| minimum_order_value    | Remove the minimum order value of the channels, by bitExpert                     | `MIT`      |
| mollie                 | Mollie payment gateway (cards, iDEAL, Bancontact, Klarna...), by Sylius          | `MIT`      |
| mondial_relay          | Remove the Mondial Relay pickup points, by OpenColibri                           | `MIT`      |
| mondial_relay_labels   | Remove the Mondial Relay labels and shipping gateways, by OpenColibri            | `MIT`      |
| paypal                 | PayPal payment gateway (PayPal Commerce Platform), by Sylius                     | `MIT`      |
| pickup_point           | Remove the Pickup Point plugin and the chosen pickup points, by Setono           | `MIT`      |
| product_bundle         | Remove the product bundles, by Sylius                                            | `MIT`      |
| product_document       | Remove the product documents and their types, by bitExpert                       | `MIT`      |
| recaptcha              | Remove Google reCAPTCHA v3 from customer registration, by karser                 | `MIT`      |
| refund                 | Remove the refunds and their credit memos, by Sylius                             | `MIT`      |
| seo                    | Remove the SEO plugin and its SEO contents, by Dedi                              | `MIT`      |
| shipping_export        | Remove the shipping gateways and the shipment exports, by BitBag                 | `MIT`      |
| sitemap                | Remove the sitemap plugin and its generated sitemaps, by Stefan Doorn            | `MIT`      |
| stripe                 | Stripe payment gateway (Checkout, Payment Element, express checkout), by FLUX-SE | `MIT`      |
| table_rate_shipping    | Remove the weight rate tables, their shipping methods are disabled, by Webgriffe | `MIT`      |
| terms                  | Remove the Terms plugin and its terms, by Setono                                 | `MIT`      |
| tier_pricing           | Remove the Tier Pricing plugin and the price tiers, by Setono                    | `MIT`      |
| wishlist               | Wishlist plugin for Sylius, by Sylius                                            | `MIT`      |

What the removal does to the database, and the migrations to commit, are explained in
[Plugin migrations](migrations.md).

## Your own `src/` layout

The plugins and the other packages do not expect the `src/` layout of sylius-standard: you (or an agent) can move
your entities and classes anywhere under `src/`, for example by domain (`src/Order/Entity/Order.php`).

- An installer or remover finds the entity it changes by the Sylius model it extends (`Order` is the class of `src/`
  that extends `Sylius\Component\Core\Model\Order`), wherever it lives.
- The code the packages copy into the shop reaches your entities through their Sylius interface (`ProductInterface`)
  or the `sylius.model.<name>.class` parameter, never through `App\Entity\…`.
- A class a task generates once and changes afterwards, such as the listener of
  [`sylius:menu:remove`](../commands/admin-menu.md), is found by its name wherever you moved it.

The files a package owns (the `Import*` classes of the fixtures and the sales kit, the storefront slots) are refreshed
in place: leave them where they are.

## Your own plugins

You can [register your own plugins](custom-plugins.md) with the `AsPluginInstaller` and `AsPluginRemover`
attributes.
