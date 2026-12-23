---
title: Shipping
description: Pickup points, Mondial Relay, Chronopost, shipping export and table rate shipping plugins for your Sylius shop.
sidebar:
  order: 5
---

Deliver the orders: carriers and pickup points at checkout, shipping rates by weight.
Add them with `castor sylius:add <plugin>` and remove them with `castor sylius:remove <plugin>` (see
[Add or remove plugins](index.md)).

| Plugin               | Description                                                                                            | License |
|----------------------|--------------------------------------------------------------------------------------------------------|---------|
| chronopost           | Chronopost relay points at checkout and shipping labels, by Studio Waaz                                | `MIT`   |
| mondial_relay        | Mondial Relay pickup points at checkout, a provider of the Setono Pickup Point plugin, by OpenColibri  | `MIT`   |
| mondial_relay_labels | Mondial Relay shipments and shipping labels from the admin, an option of mondial_relay, by OpenColibri | `MIT`   |
| pickup_point         | Pickup point chosen at checkout, for the shipping methods of a carrier, by Setono                      | `MIT`   |
| shipping_export      | Shipping gateways of the carriers, export of the shipments and their labels, by BitBag                 | `MIT`   |
| table_rate_shipping  | Shipping rates from weight tables, per channel, by Webgriffe                                           | `MIT`   |

`pickup_point` installs `setono/sylius-pickup-point-plugin` 2.x, the one for Sylius 2, still in alpha: a shipping
method given a pickup point provider (**Configuration > Shipping methods**, **Pickup point provider**) asks the customer
to choose one of its pickup points on the shipping step of the checkout, near the shipping address. The points are
fetched once the page is shown, so a slow carrier never blocks it, and the chosen point is shown on the admin order.
It wires its interfaces and traits onto the `Shipment` and `ShippingMethod` entities. The plugin ships no migration:
its columns are migrated by the one generated on install. The providers come from the carrier bundles installed next to
it (`setono/dao-bundle`, `setono/gls-webservice-bundle`, `setono/post-nord-bundle`, Danish carriers so far), or from
your own service with the `#[AsProvider]` attribute; the `dev` and `test` environments get a Faker provider, which
returns fake points, never enabled in production. No shipping method asks for a pickup point until you give it a
provider. `sylius:remove pickup_point` drops the providers of the shipping methods and the chosen pickup points.

`mondial_relay` adds the Mondial Relay pickup points ("Points Relais") as a provider of `pickup_point`, which it
installs first when the shop lacks it: it installs `opencolibri/sylius-mondial-relay-plugin` 0.x, and needs the PHP
`soap` extension, which the Docker image has. It adds the configuration and the empty `MONDIAL_RELAY_BRAND` and
`MONDIAL_RELAY_PRIVATE_KEY` of `.env`: set your merchant brand code and private key in `.env.local`, then choose
**Mondial Relay** as the **Pickup point provider** of a shipping method. `sylius:remove mondial_relay` removes the
provider from the shipping methods that used it.

`mondial_relay_labels` is an option of `mondial_relay`: it creates the Mondial Relay shipments and their PDF labels
from the admin. It requires `mondial_relay` and `shipping_export`, installed first when the shop lacks them, so the
**Plugins** page of the [dev-kit](../dev-kit/index.md) and `starter.yaml` turn it on and off like any plugin. It adds
`config/packages/opencolibri_sylius_mondial_relay_labels.yaml` and the empty `MONDIAL_RELAY_API_LOGIN` and
`MONDIAL_RELAY_API_PASSWORD` of `.env`: set the credentials of the shipment API in `.env.local` (they are not the brand
code and private key), then create a **Mondial Relay** shipping gateway (**Configuration > Shipping gateways**).
`sylius:remove mondial_relay_labels` drops the Mondial Relay gateways with their exports, and keeps the relay points.

`shipping_export` installs `bitbag/shipping-export-plugin` 4.x: it adds the shipping gateways of the carriers
(**Configuration > Shipping gateways**), each linked to shipping methods, and the export of their shipments (**Sales >
Export shipments**), which books the carrier and saves the shipping label in `shipping_labels/`, ignored by git. It
brings no carrier: a carrier plugin (`chronopost`, `mondial_relay_labels`) adds its gateway. The plugin ships no
migration: its tables are migrated by the one generated on install. `sylius:remove shipping_export` drops the gateways
and the exports; the labels already saved stay in `shipping_labels/`.

`chronopost` installs `waaz/chronopost-plugin` 2.x, Studio Waaz's continuation for Sylius 2 of the Ikuzo plugin, and
requires `pickup_point` and `shipping_export`, installed first when the shop lacks them. It needs the PHP `soap`
extension, which the Docker image has, and its SOAP client `debuss-a/mtomsoapclient` 2.x does not load on PHP 8.4+: the
4.x, which fixes it with the same API, is required next to it, aliased as 2.x. Its relay points ("Points Relais") need
no account: choose **Chronopost** as the **Pickup point provider** of a shipping method. To print the labels, create a
**Chronopost** shipping gateway with your contract number, password and addresses, and pick the shipping methods of each
Chronopost product (Chrono 13, Chrono Relais...). `sylius:remove chronopost` removes the provider from the shipping
methods that used it, and the Chronopost gateways with their exports.

`table_rate_shipping` installs `webgriffe/sylius-table-rate-shipping-plugin` 2.x: it adds the rate tables
(**Configuration > Shipping table rates**), each giving the rate of every weight limit in one currency, and the
**Table rate** calculator of the shipping methods, which picks a table per channel and charges the rate of the order
weight (the weight of the product variants). A shipping method is not offered for an order heavier than the last limit
of its table. The migrations the plugin ships are written for MySQL only: its configuration turns them off, and its
table is migrated by the one generated on install, on every platform. `sylius:remove table_rate_shipping` drops the rate
tables, and disables the shipping methods that used them, switched to a flat rate to configure before enabling them
again.
